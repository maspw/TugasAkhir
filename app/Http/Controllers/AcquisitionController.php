<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAcquisitionRequest;
use App\Models\Acquisition;
use App\Models\AssetCategory;
use App\Models\ChartOfAccount;
use App\Services\AcquisitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class AcquisitionController extends Controller
{
    public function __construct(
        private readonly AcquisitionService $acquisitionService
    ) {}

    public function index(\Illuminate\Http\Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $acquisitions = Acquisition::with('journal')
            ->withCount('items')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(fn ($sub) => $sub
                    ->where('acquisition_code', 'like', "%{$search}%")
                    ->orWhere('vendor_name', 'like', "%{$search}%")
                    ->orWhere('invoice_no', 'like', "%{$search}%"));
            })
            ->latest('acquisition_id')
            ->paginate(15)
            ->withQueryString();

        $totalValue = (float) Acquisition::sum('total_amount');
        $totalCount = Acquisition::count();

        return view('acquisitions.index', compact('acquisitions', 'totalValue', 'totalCount', 'search'));
    }

    public function create(): View
    {
        $categories = AssetCategory::orderBy('category_name')->get();
        $accounts = ChartOfAccount::orderBy('account_code')->get()->keyBy('account_code');

        $categoryMap = $categories->mapWithKeys(function (AssetCategory $cat) use ($accounts) {
            $code = $cat->asset_account_code ?: '1-2100';
            $acc = $accounts->get($code);

            return [
                $cat->category_id => [
                    'code'                => $acc?->account_code ?? $code,
                    'name'                => $acc?->account_name ?? 'Aset Tetap',
                    'useful_life_years'   => (int) $cat->useful_life_years,
                    'depreciation_method' => $cat->depreciation_method,
                    'is_depreciable'      => (bool) $cat->is_depreciable,
                ],
            ];
        });

        $paymentMap = [
            Acquisition::SOURCE_CASH => [
                'code' => $accounts->get('1-1100')?->account_code ?? '1-1100',
                'name' => $accounts->get('1-1100')?->account_name ?? 'Kas / Bank',
            ],
            Acquisition::SOURCE_CREDIT => [
                'code' => $accounts->get('2-1100')?->account_code ?? '2-1100',
                'name' => $accounts->get('2-1100')?->account_name ?? 'Utang Usaha',
            ],
            Acquisition::SOURCE_GRANT => [
                'code' => $accounts->get('4-1200')?->account_code ?? '4-1200',
                'name' => $accounts->get('4-1200')?->account_name ?? 'Pendapatan Hibah',
            ],
            Acquisition::SOURCE_GIFT => [
                'code' => $accounts->get('4-1300')?->account_code ?? '4-1300',
                'name' => $accounts->get('4-1300')?->account_name ?? 'Pendapatan Sumbangan',
            ],
        ];

        $consumable = $accounts->first(fn ($acc) => str_starts_with($acc->account_code, '1-14'));

        $consumableAccount = [
            'code' => $consumable?->account_code ?? '1-1400',
            'name' => $consumable?->account_name ?? 'Perlengkapan & Bahan Habis Pakai',
        ];

        $clearing = $accounts->get('1-2105');
        $clearingAccount = [
            'code' => $clearing?->account_code ?? '1-2105',
            'name' => $clearing?->account_name ?? 'Aset Tetap Belum Dikonversi',
        ];

        return view('acquisitions.create', compact(
            'categories',
            'categoryMap',
            'paymentMap',
            'consumableAccount',
            'clearingAccount'
        ));
    }

    public function store(StoreAcquisitionRequest $request): RedirectResponse
    {
        try {
            $acquisition = $this->acquisitionService->recordAcquisition($request->validated());

            return redirect()
                ->route('acquisitions.show', $acquisition->acquisition_id)
                ->with('success', 'Dokumen perolehan berhasil dicatat dan jurnal ACQ telah diposting secara otomatis.');
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['system' => 'Gagal memproses transaksi: ' . $e->getMessage()]);
        }
    }

    public function show(Acquisition $acquisition): View
    {
        $acquisition->load([
            'items.category',
            'items.assets',
            'items.consumableItems',
            'journal.details.account',
            'journals' => fn ($q) => $q->where('source_type', 'conversion')->with('details.account')->orderBy('journal_id'),
            'payments.journal:journal_id,no_ref,transaction_date',
            'payments.paymentAccount:account_id,account_code,account_name',
        ]);

        return view('acquisitions.show', compact('acquisition'));
    }
}
