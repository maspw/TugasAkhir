<?php

namespace App\Services;

use App\Exceptions\LegacyAssetImportException;
use App\Models\AssetCategory;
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

    /**
     * Impor aset lama tanpa faktur. Tidak membuat jurnal ACQ maupun baris acquisitions.
     *
     * @return array{count: int, total_cost_cents: int}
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

            $seenCodes = [];
            $prepared = [];
            $errors = [];

            foreach ($dataRows as $row) {
                $values = $this->valuesFor($row['cells'], $headerMap);
                $rowNumber = $row['number'];
                $rowErrors = [];

                $this->validateRow($values, $categories, $seenCodes, $rowNumber, $rowErrors);

                if ($rowErrors !== []) {
                    $errors[] = 'Baris ' . $rowNumber . ': ' . implode(' ', $rowErrors);

                    continue;
                }

                $acquisitionDate = $this->parseDate($values['acquisition_date'])->toDateString();

                $prepared[] = [
                    'tenant_id'                 => $tenantId,
                    'category_id'               => $categories->get(mb_strtoupper(trim($values['category_code'])))->category_id,
                    'acquisition_item_id'       => null,
                    'asset_code'                => trim($values['asset_code']),
                    'asset_name'                => trim($values['asset_name']),
                    'acquisition_date'          => $acquisitionDate,
                    'conversion_date'           => $acquisitionDate,
                    'acquisition_cost'          => $this->parseMoney($values['acquisition_cost']) / 100,
                    'book_value'                => $this->parseMoney($values['book_value']) / 100,
                    'accumulated_depreciation'  => $this->parseMoney($values['accumulated_depreciation']) / 100,
                    'accumulated_impairment'    => $this->parseMoney($values['accumulated_impairment']) / 100,
                    'residual_value'            => ($this->parseMoney($values['residual_value'] ?? '') ?? 0) / 100,
                    'useful_life_months'        => $this->parseUsefulLife($values['useful_life_months'] ?? ''),
                    'depreciation_method'       => $this->parseMethod($values['depreciation_method'] ?? ''),
                    'status'                    => $this->parseStatus($values['status'] ?? ''),
                    'created_at'                => now(),
                    'updated_at'                => now(),
                ];
            }

            if ($errors !== []) {
                throw new LegacyAssetImportException($errors);
            }

            $totalCostCents = 0;

            foreach ($prepared as $row) {
                $totalCostCents += (int) round($row['acquisition_cost'] * 100);
            }

            foreach (array_chunk($prepared, 500) as $chunk) {
                DB::table('assets')->insert($chunk);
            }

            return ['count' => count($prepared), 'total_cost_cents' => $totalCostCents];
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
            ['LEGACY-001', 'Mesin Produksi Lama', $categoryCode, '2024-01-15', 10000000, 2500000, 0, 7500000, 0, 60, 'straight_line', 'active'],
            ['LEGACY-002', 'Kendaraan Operasional Lama', $categoryCode, '2024-03-01', 150000000, 55000000, 0, 95000000, 0, 96, 'straight_line', 'active'],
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
                    (string) ($category->depreciation_method ?? 'straight_line'),
                    (string) $category->useful_life_years,
                ];
            });

        $rows[] = [];
        $rows[] = ['Pilihan depreciation_method', 'straight_line', 'declining_balance'];
        $rows[] = ['Pilihan status', 'active', 'fully_depreciated', 'disposed'];
        $rows[] = ['Rumus wajib', 'acquisition_cost - accumulated_depreciation - accumulated_impairment = book_value', '', ''];

        return $rows;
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

    private function validateRow(
        array $values,
        Collection $categories,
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

                if (DB::table('assets')->where('asset_code', $code)->exists()) {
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
        $category = $categoryCode !== ''
            ? $categories->get(mb_strtoupper($categoryCode))
            : null;

        if ($categoryCode === '') {
            $errors[] = 'category_code wajib diisi.';
        } elseif (! $category) {
            $errors[] = "Kategori {$categoryCode} tidak ditemukan untuk tenant aktif.";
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

        if (trim($values['residual_value']) !== '') {
            $residualCents = $this->parseMoney($values['residual_value']);

            if ($residualCents === null) {
                $errors[] = 'residual_value harus berupa angka.';
            } elseif ($residualCents < 0) {
                $errors[] = 'residual_value tidak boleh negatif.';
            }
        }

        if (trim($values['useful_life_months']) !== '') {
            $life = trim($values['useful_life_months']);

            if (! preg_match('/^\d+$/', $life) || (int) $life < 1 || (int) $life > 600) {
                $errors[] = 'useful_life_months harus bilangan bulat 1 sampai 600.';
            }
        }

        if (trim($values['depreciation_method']) !== ''
            && $this->parseMethod($values['depreciation_method']) === null) {
            $errors[] = 'depreciation_method harus straight_line atau declining_balance.';
        }

        if (trim($values['status']) !== '' && $this->parseStatus($values['status']) === null) {
            $errors[] = 'status harus active, fully_depreciated, atau disposed.';
        }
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
