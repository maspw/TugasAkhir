<?php

namespace App\Services;

use App\Exceptions\LegacyAssetImportException;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalHeader;
use App\Support\Xlsx;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LegacyAssetImportService
{
    public const HEADERS = [
        'asset_code',
        'asset_name',
        'category_code',
        'acquisition_date',
        'acquisition_cost',
        'accumulated_depreciation',
        'accumulated_impairment',
        'book_value',
        'residual_value',
        'useful_life_months',
        'depreciation_method',
        'status',
        'initial_elapsed_months',
    ];

    public const REQUIRED_HEADERS = [
        'asset_code',
        'asset_name',
        'category_code',
        'acquisition_date',
        'acquisition_cost',
        'accumulated_depreciation',
        'accumulated_impairment',
        'book_value',
    ];

    public function __construct(
        private readonly DocumentNumberService $documentNumberService
    ) {}

    /**
     * Impor aset lama tanpa faktur disertai Jurnal Saldo Awal (OPN) secara atomik.
     * Tidak membuat jurnal ACQ maupun baris acquisitions.
     *
     * @return array{count: int, total_cost_cents: int, journal: ?JournalHeader}
     */
    public function import(UploadedFile $file, int $tenantId): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        $rows = match ($extension) {
            'csv', 'txt' => $this->readCsv($path),
            'xlsx'       => Xlsx::readFirstSheet($path),
            default      => throw new LegacyAssetImportException([
                'Format file tidak didukung. Gunakan file .xlsx atau .csv sesuai template.',
            ]),
        };

        if ($rows === []) {
            throw new LegacyAssetImportException(['File kosong. Tidak ada header atau baris data.']);
        }

        $headerRow = $rows[0];
        $headerMap = $this->headerMap($headerRow['cells']);
        $missing = array_values(array_diff(self::REQUIRED_HEADERS, array_keys($headerMap)));

        if ($missing !== []) {
            throw new LegacyAssetImportException([
                'Baris 1: Kolom wajib tidak ditemukan: ' . implode(', ', $missing)
                . '. Unduh template terbaru agar nama kolom sesuai.',
            ]);
        }

        $dataRows = array_values(array_filter(
            array_slice($rows, 1),
            fn (array $row) => $this->rowHasValue($row['cells'])
        ));

        if ($dataRows === []) {
            throw new LegacyAssetImportException([
                'Baris 1: Tidak ada baris data setelah header. Isi minimal satu aset.',
            ]);
        }

        return DB::transaction(function () use ($dataRows, $headerMap, $tenantId) {
            $categories = AssetCategory::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->get()
                ->keyBy(fn (AssetCategory $category) => mb_strtoupper(trim((string) $category->category_code)));

            $accountsByCode = ChartOfAccount::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->get()
                ->keyBy(fn (ChartOfAccount $account) => trim((string) $account->account_code));

            $existingCodesMap = $this->loadExistingAssetCodesMap($dataRows, $headerMap, $tenantId);

            $seenCodes = [];
            $prepared = [];
            $journalRows = [];
            $errors = [];
            $now = now();

            foreach ($dataRows as $row) {
                $values = $this->valuesFor($row['cells'], $headerMap);
                $rowNumber = $row['number'];
                $rowErrors = [];

                $this->validateRow(
                    $values,
                    $categories,
                    $accountsByCode,
                    $existingCodesMap,
                    $seenCodes,
                    $rowNumber,
                    $rowErrors
                );

                if ($rowErrors !== []) {
                    $errors[] = 'Baris ' . $rowNumber . ': ' . implode(' ', $rowErrors);

                    continue;
                }

                /** @var AssetCategory $category */
                $category = $categories->get(mb_strtoupper(trim($values['category_code'])));
                $isDepreciable = (bool) $category->is_depreciable;
                $acquisitionDate = $this->parseDate($values['acquisition_date'])->toDateString();

                $costCents = (int) $this->parseMoney($values['acquisition_cost']);
                $depCents = (int) $this->parseMoney($values['accumulated_depreciation']);
                $impCents = (int) $this->parseMoney($values['accumulated_impairment']);
                $bookCents = (int) $this->parseMoney($values['book_value']);
                $residualCents = (int) ($this->parseMoney($values['residual_value'] ?? '') ?? 0);

                $usefulLifeMonths = $isDepreciable
                    ? ($this->parseUsefulLife($values['useful_life_months'] ?? '')
                        ?? ($category->useful_life_years > 0 ? (int) $category->useful_life_years * 12 : null))
                    : null;

                $depreciationMethod = $isDepreciable
                    ? ($this->parseMethod($values['depreciation_method'] ?? '')
                        ?? $category->depreciation_method
                        ?? 'straight_line')
                    : null;

                $elapsedMonths = $isDepreciable
                    ? $this->parseElapsedMonths($values['initial_elapsed_months'] ?? '')
                    : 0;

                $status = (string) $this->parseStatus($values['status'] ?? '');

                $prepared[] = [
                    'tenant_id'                => $tenantId,
                    'category_id'              => $category->category_id,
                    'acquisition_item_id'      => null,
                    'asset_code'               => trim($values['asset_code']),
                    'asset_name'               => trim($values['asset_name']),
                    'acquisition_date'         => $acquisitionDate,
                    'conversion_date'          => $acquisitionDate,
                    'acquisition_cost'         => $this->formatCents($costCents),
                    'book_value'               => $this->formatCents($bookCents),
                    'accumulated_depreciation' => $this->formatCents($depCents),
                    'accumulated_impairment'   => $this->formatCents($impCents),
                    'residual_value'           => $this->formatCents($residualCents),
                    'useful_life_months'       => $usefulLifeMonths,
                    'initial_elapsed_months'   => $elapsedMonths,
                    'useful_life_locked'       => $isDepreciable,
                    'depreciation_method'      => $depreciationMethod,
                    'status'                   => $status,
                    'created_at'               => $now,
                    'updated_at'               => $now,
                ];

                if ($status !== 'disposed') {
                    $accountCode = trim((string) $category->asset_account_code);
                    /** @var ChartOfAccount $assetAccount */
                    $assetAccount = $accountsByCode->get($accountCode);

                    $journalRows[] = [
                        'asset_account_id' => (int) $assetAccount->account_id,
                        'cost_cents'       => $costCents,
                        'dep_cents'        => $depCents,
                        'imp_cents'        => $impCents,
                        'book_cents'       => $bookCents,
                    ];
                }
            }

            if ($errors !== []) {
                throw new LegacyAssetImportException($errors);
            }

            $totalCostCents = 0;

            foreach ($journalRows as $jRow) {
                $totalCostCents += $jRow['cost_cents'];
            }

            foreach (array_chunk($prepared, 500) as $chunk) {
                DB::table('assets')->insert($chunk);
            }

            $journalHeader = $journalRows !== []
                ? $this->createOpeningBalanceJournal($tenantId, $journalRows, $accountsByCode, $now)
                : null;

            return [
                'count'            => count($prepared),
                'total_cost_cents' => $totalCostCents,
                'journal'          => $journalHeader,
            ];
        });
    }

    /**
     * @return array<int, array<int, string|int>>
     */
    public function templateRows(int $tenantId): array
    {
        $category = AssetCategory::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->orderBy('category_code')
            ->first();

        $categoryCode = $category?->category_code ?: 'IT';

        return [
            self::HEADERS,
            ['LEGACY-001', 'Mesin Produksi Lama', $categoryCode, '2024-01-15', 10000000, 2500000, 0, 7500000, 0, 60, 'straight_line', 'active', 15],
            ['LEGACY-002', 'Kendaraan Operasional Lama', $categoryCode, '2024-03-01', 150000000, 55000000, 0, 95000000, 0, 96, 'straight_line', 'active', 35],
        ];
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function categoryReferenceRows(int $tenantId): array
    {
        $rows = [['category_code', 'category_name', 'depreciation_method', 'useful_life_years']];

        AssetCategory::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->orderBy('category_code')
            ->get()
            ->each(function (AssetCategory $category) use (&$rows) {
                $rows[] = [
                    (string) $category->category_code,
                    (string) $category->category_name,
                    $category->is_depreciable ? (string) ($category->depreciation_method ?? 'straight_line') : 'non-depreciable',
                    (string) $category->useful_life_years,
                ];
            });

        $rows[] = [];
        $rows[] = ['Pilihan depreciation_method', 'straight_line', 'declining_balance'];
        $rows[] = ['Pilihan status', 'active', 'fully_depreciated'];
        $rows[] = ['Rumus wajib', 'acquisition_cost - accumulated_depreciation - accumulated_impairment = book_value', '', ''];

        return $rows;
    }

    /**
     * Bentuk 1 Jurnal Saldo Awal Batch (OPN) seimbang untuk seluruh aset migrasi aktif / fully_depreciated.
     *
     * @param array<int, array{asset_account_id: int, cost_cents: int, dep_cents: int, imp_cents: int, book_cents: int}> $journalRows
     * @param Collection<string, ChartOfAccount> $accountsByCode
     */
    private function createOpeningBalanceJournal(
        int $tenantId,
        array $journalRows,
        Collection $accountsByCode,
        Carbon $migrationDate
    ): JournalHeader {
        $debitCentsByAccountId = [];
        $totalDepCents = 0;
        $totalImpCents = 0;
        $totalBookCents = 0;

        foreach ($journalRows as $row) {
            $accountId = $row['asset_account_id'];
            $debitCentsByAccountId[$accountId] = ($debitCentsByAccountId[$accountId] ?? 0) + $row['cost_cents'];
            $totalDepCents += $row['dep_cents'];
            $totalImpCents += $row['imp_cents'];
            $totalBookCents += $row['book_cents'];
        }

        $totalDebitCents = array_sum($debitCentsByAccountId);
        $totalCreditCents = $totalDepCents + $totalImpCents + $totalBookCents;

        if ($totalDebitCents <= 0 || $totalDebitCents !== $totalCreditCents) {
            throw new RuntimeException('Jurnal saldo awal migrasi (OPN) tidak seimbang. Transaksi dibatalkan.');
        }

        $creditLines = [];

        if ($totalDepCents > 0) {
            $accDepCode = (string) config('accounting.accounts.accumulated_depreciation', '1-2190');
            $accDepAccount = $accountsByCode->get($accDepCode);

            if (! $accDepAccount) {
                throw new LegacyAssetImportException([
                    "Akun COA Akumulasi Penyusutan ({$accDepCode}) belum tersedia untuk tenant aktif.",
                ]);
            }

            $creditLines[] = [
                'account_id' => (int) $accDepAccount->account_id,
                'cents'      => $totalDepCents,
            ];
        }

        if ($totalImpCents > 0) {
            $accImpCode = (string) config('accounting.accounts.accumulated_impairment', '1-2195');
            $accImpAccount = $accountsByCode->get($accImpCode);

            if (! $accImpAccount) {
                throw new LegacyAssetImportException([
                    "Akun COA Akumulasi Penurunan Nilai ({$accImpCode}) belum tersedia untuk tenant aktif.",
                ]);
            }

            $creditLines[] = [
                'account_id' => (int) $accImpAccount->account_id,
                'cents'      => $totalImpCents,
            ];
        }

        if ($totalBookCents > 0) {
            $equityCode = (string) config('accounting.accounts.opening_equity', '3-1100');
            $equityAccount = $accountsByCode->get($equityCode)
                ?? ChartOfAccount::withoutGlobalScopes()->firstOrCreate(
                    [
                        'tenant_id'    => $tenantId,
                        'account_code' => $equityCode,
                    ],
                    [
                        'account_name'     => 'Ekuitas / Saldo Awal Migrasi',
                        'account_type'     => 'Ekuitas',
                        'normal_balance'   => 'kredit',
                        'is_system_locked' => true,
                    ]
                );

            $creditLines[] = [
                'account_id' => (int) $equityAccount->account_id,
                'cents'      => $totalBookCents,
            ];
        }

        $entryCreditCents = array_sum(array_column($creditLines, 'cents'));

        if ($totalDebitCents !== $entryCreditCents) {
            throw new RuntimeException('Total baris debit dan kredit jurnal OPN tidak seimbang.');
        }

        $noRef = $this->documentNumberService->nextJournalRef('OPN', $migrationDate);

        $journalHeader = JournalHeader::withoutGlobalScopes()->create([
            'tenant_id'        => $tenantId,
            'no_ref'           => $noRef,
            'transaction_date' => $migrationDate->toDateString(),
            'description'      => 'Saldo Awal Migrasi Aset Lama (' . count($journalRows) . ' unit)',
            'source_type'      => 'opening_balance',
            'source_code'      => $noRef,
        ]);

        foreach ($debitCentsByAccountId as $accountId => $cents) {
            if ($cents <= 0) {
                continue;
            }

            JournalEntry::create([
                'journal_id' => $journalHeader->journal_id,
                'account_id' => $accountId,
                'debit'      => $this->formatCents($cents),
                'kredit'     => '0.00',
            ]);
        }

        foreach ($creditLines as $creditLine) {
            JournalEntry::create([
                'journal_id' => $journalHeader->journal_id,
                'account_id' => $creditLine['account_id'],
                'debit'      => '0.00',
                'kredit'     => $this->formatCents($creditLine['cents']),
            ]);
        }

        return $journalHeader;
    }

    /**
     * Preload kode aset eksisting khusus dalam scope tenant_id aktif untuk mencegah N+1 query.
     *
     * @param array<int, array{number: int, cells: array<int, string>}> $dataRows
     * @param array<string, int> $headerMap
     * @return array<string, true>
     */
    private function loadExistingAssetCodesMap(array $dataRows, array $headerMap, int $tenantId): array
    {
        if (! isset($headerMap['asset_code'])) {
            return [];
        }

        $codeIndex = $headerMap['asset_code'];
        $candidateCodes = [];

        foreach ($dataRows as $row) {
            $rawCode = trim((string) ($row['cells'][$codeIndex] ?? ''));
            if ($rawCode !== '' && mb_strlen($rawCode) <= 100) {
                $candidateCodes[] = $rawCode;
            }
        }

        if ($candidateCodes === []) {
            return [];
        }

        $existingMap = [];

        foreach (array_chunk(array_values(array_unique($candidateCodes)), 500) as $chunk) {
            $found = DB::table('assets')
                ->where('tenant_id', $tenantId)
                ->whereIn('asset_code', $chunk)
                ->lockForUpdate()
                ->pluck('asset_code');

            foreach ($found as $existingCode) {
                $existingMap[mb_strtoupper(trim((string) $existingCode))] = true;
            }
        }

        return $existingMap;
    }

    /**
     * @param array<int, string> $cells
     * @return array<string, int>
     */
    private function headerMap(array $cells): array
    {
        $map = [];

        foreach ($cells as $index => $raw) {
            $key = $this->normalizeHeader($raw);

            if ($key !== '' && ! isset($map[$key])) {
                $map[$key] = $index;
            }
        }

        return $map;
    }

    private function normalizeHeader(string $raw): string
    {
        $key = strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $raw)));
        $key = preg_replace('/[^a-z0-9]+/', '_', $key) ?? '';

        return trim($key, '_');
    }

    /**
     * @param array<int, string> $cells
     * @return array<string, string>
     */
    private function valuesFor(array $cells, array $headerMap): array
    {
        $values = [];

        foreach (self::HEADERS as $header) {
            $values[$header] = isset($headerMap[$header])
                ? trim((string) ($cells[$headerMap[$header]] ?? ''))
                : '';
        }

        return $values;
    }

    private function rowHasValue(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param Collection<string, AssetCategory> $categories
     * @param Collection<string, ChartOfAccount> $accountsByCode
     * @param array<string, true> $existingCodesMap
     * @param array<string, int> $seenCodes
     * @param array<int, string> $errors
     */
    private function validateRow(
        array $values,
        Collection $categories,
        Collection $accountsByCode,
        array $existingCodesMap,
        array &$seenCodes,
        int $rowNumber,
        array &$errors
    ): void {
        $code = trim($values['asset_code']);
        $codeKey = mb_strtoupper($code);

        if ($code === '') {
            $errors[] = 'asset_code wajib diisi.';
        } elseif (mb_strlen($code) > 100) {
            $errors[] = 'asset_code maksimal 100 karakter.';
        } else {
            if (isset($seenCodes[$codeKey])) {
                $errors[] = "asset_code {$code} duplikat di file (sudah dipakai baris {$seenCodes[$codeKey]}).";
            } else {
                $seenCodes[$codeKey] = $rowNumber;

                if (isset($existingCodesMap[$codeKey])) {
                    $errors[] = "asset_code {$code} sudah terdaftar di sistem.";
                }
            }
        }

        $name = trim($values['asset_name']);

        if ($name === '') {
            $errors[] = 'asset_name wajib diisi.';
        } elseif (mb_strlen($name) > 255) {
            $errors[] = 'asset_name maksimal 255 karakter.';
        }

        $categoryCode = trim($values['category_code']);
        /** @var ?AssetCategory $category */
        $category = $categoryCode !== ''
            ? $categories->get(mb_strtoupper($categoryCode))
            : null;

        if ($categoryCode === '') {
            $errors[] = 'category_code wajib diisi.';
        } elseif (! $category) {
            $errors[] = "Kategori {$categoryCode} tidak ditemukan untuk tenant aktif.";
        } else {
            $assetAccountCode = trim((string) $category->asset_account_code);

            if ($assetAccountCode === '') {
                $errors[] = "Kategori {$category->category_code} belum memiliki kode akun COA Aset Tetap.";
            } elseif (! $accountsByCode->has($assetAccountCode)) {
                $errors[] = "Akun COA Aset Tetap ({$assetAccountCode}) untuk kategori {$category->category_code} tidak ditemukan pada tenant aktif.";
            }
        }

        $acquisitionDate = $this->parseDate($values['acquisition_date']);

        if ($acquisitionDate === null) {
            $errors[] = 'acquisition_date tidak valid. Gunakan format YYYY-MM-DD.';
        }

        $costCents = $this->parseMoney($values['acquisition_cost']);
        $depreciationCents = $this->parseMoney($values['accumulated_depreciation']);
        $impairmentCents = $this->parseMoney($values['accumulated_impairment']);
        $bookCents = $this->parseMoney($values['book_value']);

        if ($costCents === null) {
            $errors[] = 'acquisition_cost wajib berupa angka.';
        } elseif ($costCents <= 0) {
            $errors[] = 'acquisition_cost harus lebih besar dari 0.';
        }

        if ($depreciationCents === null) {
            $errors[] = 'accumulated_depreciation wajib berupa angka.';
        } elseif ($depreciationCents < 0) {
            $errors[] = 'accumulated_depreciation tidak boleh negatif.';
        }

        if ($impairmentCents === null) {
            $errors[] = 'accumulated_impairment wajib berupa angka.';
        } elseif ($impairmentCents < 0) {
            $errors[] = 'accumulated_impairment tidak boleh negatif.';
        }

        if ($bookCents === null) {
            $errors[] = 'book_value wajib berupa angka.';
        } elseif ($bookCents < 0) {
            $errors[] = 'book_value tidak boleh negatif.';
        }

        if (
            $costCents !== null && $costCents > 0
            && $depreciationCents !== null && $depreciationCents >= 0
            && $impairmentCents !== null && $impairmentCents >= 0
            && $bookCents !== null && $bookCents >= 0
        ) {
            $difference = $costCents - $depreciationCents - $impairmentCents - $bookCents;

            if ($difference !== 0) {
                $errors[] = 'Nilai tidak seimbang: acquisition_cost - accumulated_depreciation - accumulated_impairment '
                    . 'harus sama dengan book_value (selisih Rp '
                    . number_format(abs($difference) / 100, 2, ',', '.') . ').';
            }
        }

        $rawResidual = trim($values['residual_value'] ?? '');
        $effectiveResidualCents = 0;

        if ($rawResidual !== '') {
            $residualCents = $this->parseMoney($rawResidual);

            if ($residualCents === null) {
                $errors[] = 'residual_value harus berupa angka.';
                $effectiveResidualCents = null;
            } elseif ($residualCents < 0) {
                $errors[] = 'residual_value tidak boleh negatif.';
                $effectiveResidualCents = null;
            } else {
                $effectiveResidualCents = $residualCents;

                if ($bookCents !== null && $bookCents >= 0 && $residualCents > $bookCents) {
                    $errors[] = 'residual_value tidak boleh melebihi book_value.';
                }

                if (
                    $category
                    && (bool) $category->is_depreciable
                    && $costCents !== null
                    && $costCents > 0
                    && $residualCents >= $costCents
                ) {
                    $errors[] = 'residual_value harus lebih kecil dari acquisition_cost untuk aset yang disusutkan.';
                }
            }
        }

        $rawLife = trim($values['useful_life_months'] ?? '');
        $rawMethod = trim($values['depreciation_method'] ?? '');
        $rawElapsed = trim($values['initial_elapsed_months'] ?? '');

        if ($category && ! (bool) $category->is_depreciable) {
            if ($depreciationCents !== null && $depreciationCents > 0) {
                $errors[] = "Kategori {$category->category_code} tidak disusutkan (non-depreciable); accumulated_depreciation wajib 0.";
            }

            if ($rawMethod !== '') {
                $errors[] = "Kategori {$category->category_code} tidak disusutkan; depreciation_method wajib dikosongkan.";
            }

            if ($rawLife !== '') {
                $errors[] = "Kategori {$category->category_code} tidak disusutkan; useful_life_months wajib dikosongkan.";
            }

            if ($rawElapsed !== '') {
                if (! preg_match('/^\d+$/', $rawElapsed)) {
                    $errors[] = 'initial_elapsed_months harus bilangan bulat >= 0.';
                } elseif ((int) $rawElapsed !== 0) {
                    $errors[] = "Kategori {$category->category_code} tidak disusutkan; initial_elapsed_months wajib 0.";
                }
            }
        } else {
            $parsedLife = null;

            if ($rawLife !== '') {
                if (! preg_match('/^\d+$/', $rawLife) || (int) $rawLife < 1 || (int) $rawLife > 600) {
                    $errors[] = 'useful_life_months harus bilangan bulat 1 sampai 600.';
                } else {
                    $parsedLife = (int) $rawLife;
                }
            }

            if ($rawMethod !== '' && $this->parseMethod($rawMethod) === null) {
                $errors[] = 'depreciation_method harus straight_line atau declining_balance.';
            }

            $effectiveMaxLife = $parsedLife;

            if ($rawLife === '' && $category && (int) $category->useful_life_years > 0) {
                $effectiveMaxLife = (int) $category->useful_life_years * 12;
            }

            if ($rawElapsed !== '') {
                if (! preg_match('/^\d+$/', $rawElapsed) || (int) $rawElapsed > 600) {
                    $errors[] = 'initial_elapsed_months harus bilangan bulat 0 sampai 600.';
                } elseif ($effectiveMaxLife !== null && (int) $rawElapsed > $effectiveMaxLife) {
                    $errors[] = 'initial_elapsed_months tidak boleh melebihi useful_life_months.';
                }
            }
        }

        $rawStatus = trim($values['status'] ?? '');
        $parsedStatus = $this->parseStatus($rawStatus);

        if ($rawStatus !== '' && $parsedStatus === null) {
            $errors[] = 'status harus active atau fully_depreciated.';
        } elseif ($parsedStatus === 'disposed') {
            $errors[] = 'Impor aset dengan status disposed tidak diizinkan pada migrasi saldo awal.';
        } elseif ($parsedStatus === 'fully_depreciated') {
            if ($category && ! (bool) $category->is_depreciable) {
                $errors[] = "Kategori {$category->category_code} tidak disusutkan; status tidak boleh fully_depreciated.";
            } elseif ($bookCents !== null && $bookCents >= 0 && $effectiveResidualCents !== null && $bookCents > $effectiveResidualCents) {
                $errors[] = 'Status fully_depreciated mewajibkan book_value tidak melebihi residual_value (selisih 0).';
            }
        } elseif ($parsedStatus === 'active' && $category && (bool) $category->is_depreciable) {
            if ($bookCents !== null && $bookCents >= 0 && $effectiveResidualCents !== null && $bookCents <= $effectiveResidualCents) {
                $errors[] = 'Status active pada aset depreciable mewajibkan book_value lebih besar dari residual_value; ubah status menjadi fully_depreciated.';
            }
        }
    }

    private function formatCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    private function parseDate(string $raw): ?Carbon
    {
        $value = trim($raw);

        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d+(\.\d+)?$/', $value)) {
            $serial = (int) floor((float) $value);

            if ($serial > 0 && $serial < 80000) {
                // Serial date Excel; koreksi bug tahun kabisat 1900 pada serial < 60.
                return Carbon::create(1899, 12, $serial < 60 ? 31 : 30)
                    ->addDays($serial)
                    ->startOfDay();
            }
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d'] as $format) {
            try {
                $date = Carbon::createFromFormat('!' . $format, $value);
            } catch (\Throwable) {
                continue;
            }

            if ($date && $date->format($format) === $value) {
                return $date;
            }
        }

        return null;
    }

    private function parseMoney(string $raw): ?int
    {
        $value = trim($raw);

        if ($value === '') {
            return null;
        }

        $value = preg_replace('/^(rp\.?|idr)\s*/i', '', $value) ?? $value;
        $value = str_replace(["\xc2\xa0", ' '], '', $value);
        $value = preg_replace('/[^0-9,.\-]/', '', $value) ?? '';

        if ($value === '' || ! preg_match('/^-?[\d.,]+$/', $value)) {
            return null;
        }

        $negative = str_starts_with($value, '-');
        $value = ltrim($value, '-');

        $lastComma = strrpos($value, ',');
        $lastDot = strrpos($value, '.');

        if ($lastComma !== false && $lastDot !== false) {
            if ($lastComma > $lastDot) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif ($lastComma !== false) {
            $value = $this->normalizeSingleSeparator($value, ',');
        } elseif ($lastDot !== false) {
            $value = $this->normalizeSingleSeparator($value, '.');
        }

        if ($value === '' || ! is_numeric($value)) {
            return null;
        }

        $cents = (int) round(((float) $value) * 100);

        return $negative ? -$cents : $cents;
    }

    private function normalizeSingleSeparator(string $value, string $separator): string
    {
        $parts = explode($separator, $value);

        if (count($parts) > 2) {
            return implode('', $parts);
        }

        $decimals = strlen($parts[1] ?? '');

        if ($decimals === 0) {
            return $parts[0];
        }

        if ($decimals <= 2) {
            return $parts[0] . '.' . $parts[1];
        }

        return implode('', $parts);
    }

    private function parseUsefulLife(string $raw): ?int
    {
        $value = trim($raw);

        return $value !== '' && preg_match('/^\d+$/', $value) ? (int) $value : null;
    }

    private function parseElapsedMonths(string $raw): int
    {
        $value = trim($raw);

        return $value !== '' && preg_match('/^\d+$/', $value) ? (int) $value : 0;
    }

    private function parseMethod(string $raw): ?string
    {
        $value = strtolower(trim($raw));

        return in_array($value, ['straight_line', 'declining_balance'], true) ? $value : null;
    }

    private function parseStatus(string $raw): ?string
    {
        $value = strtolower(trim($raw));

        if ($value === '') {
            return 'active';
        }

        return in_array($value, ['active', 'fully_depreciated', 'disposed'], true) ? $value : null;
    }

    /**
     * @return array<int, array{number: int, cells: array<int, string>}>
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('File CSV tidak dapat dibaca.');
        }

        try {
            $firstLine = (string) fgets($handle);
            $delimiter = $this->detectDelimiter($firstLine);
            rewind($handle);

            $rows = [];
            $number = 0;

            while (($record = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $number++;
                $cells = array_map(fn ($value) => $value === null ? '' : (string) $value, $record);

                if ($number === 1 && isset($cells[0])) {
                    $cells[0] = preg_replace('/^\xEF\xBB\xBF/', '', $cells[0]) ?? $cells[0];
                }

                $rows[] = ['number' => $number, 'cells' => $cells];
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    private function detectDelimiter(string $firstLine): string
    {
        $candidates = [',' => substr_count($firstLine, ','), ';' => substr_count($firstLine, ';'), "\t" => substr_count($firstLine, "\t")];
        arsort($candidates);

        return (string) array_key_first($candidates) ?: ',';
    }
}
