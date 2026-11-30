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

    public function index(): View
    {
        $acquisitions = Acquisition::with(['asset.category', 'journal'])
            ->latest('acquisition_id')
            ->paginate(15);

        $totalValue = Acquisition::join('assets', 'acquisitions.asset_id', '=', 'assets.asset_id')
            ->sum('assets.acquisition_cost');

        $totalCount = Acquisition::count();

        return view('acquisitions.index', compact('acquisitions', 'totalValue', 'totalCount'));
    }

    public function create(): View
    {
        $categories = AssetCategory::orderBy('category_name')->get();
        $accounts = ChartOfAccount::orderBy('account_code')->get()->keyBy('account_code');

        // Mapping kategori -> kode akun aset tetap & metadata penyusutan untuk Alpine.js
        $categoryAccountMap = $categories->mapWithKeys(function (AssetCategory $cat) use ($accounts) {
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

        $paymentAccountMap = [
            'tunai' => [
                'code' => $accounts->get('1-1100')?->account_code ?? '1-1100',
                'name' => $accounts->get('1-1100')?->account_name ?? 'Kas / Bank',
            ],
            'kredit' => [
                'code' => $accounts->get('2-1100')?->account_code ?? '2-1100',
                'name' => $accounts->get('2-1100')?->account_name ?? 'Utang Usaha',
            ],
            'hibah' => [
                'code' => $accounts->get('4-1200')?->account_code ?? '4-1200',
                'name' => $accounts->get('4-1200')?->account_name ?? 'Pendapatan Hibah',
            ],
        ];

        return view('acquisitions.create', compact('categories', 'categoryAccountMap', 'paymentAccountMap'));
    }

    public function store(StoreAcquisitionRequest $request): RedirectResponse
    {
        try {
            $acquisition = $this->acquisitionService->recordAcquisition($request->validated());

            return redirect()
                ->route('acquisitions.show', $acquisition->acquisition_id)
                ->with('success', 'Perolehan aset berhasil dicatat dan jurnal umum telah diposting secara otomatis.');
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['system' => 'Gagal memproses transaksi: ' . $e->getMessage()]);
        }
    }

    public function show(Acquisition $acquisition): View
    {
        $acquisition->load([
            'asset.category',
            'journal.details.account',
        ]);

        return view('acquisitions.show', compact('acquisition'));
    }
}
