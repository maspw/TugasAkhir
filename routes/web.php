<?php

use App\Http\Controllers\AcquisitionController;
use App\Http\Controllers\AcquisitionConversionController;
use App\Http\Controllers\AssetCategoryController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetDisposalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChartOfAccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepreciationController;
use App\Http\Controllers\ImpairmentController;
use App\Http\Controllers\ImpairmentReversalController;
use App\Http\Controllers\LegacyAssetImportController;
use App\Http\Controllers\PostAcquisitionCostController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorPaymentController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('master')->name('master.')->group(function () {
        Route::resource('categories', AssetCategoryController::class)
            ->only(['index', 'store', 'update'])
            ->parameters(['categories' => 'category']);

        Route::resource('coa', ChartOfAccountController::class)
            ->only(['index', 'store', 'update'])
            ->parameters(['coa' => 'coa']);

        Route::resource('users', UserController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['users' => 'user'])
            ->middleware('role:admin');
    });

    // Impor aset lama tanpa faktur; harus didaftarkan sebelum resource assets.
    Route::middleware('role:admin,staff_aset')->group(function () {
        Route::get('assets/import', [LegacyAssetImportController::class, 'index'])
            ->name('assets.import.index');
        Route::post('assets/import', [LegacyAssetImportController::class, 'store'])
            ->name('assets.import.store');
        Route::get('assets/import/template/{format}', [LegacyAssetImportController::class, 'template'])
            ->whereIn('format', ['csv', 'xlsx'])
            ->name('assets.import.template');
    });

    Route::resource('assets', AssetController::class)
        ->only(['index', 'show', 'update']);

    Route::resource('acquisitions', AcquisitionController::class)
        ->only(['index', 'create', 'store', 'show']);

    // Konversi/penetapan unit dari acquisition_items: tanpa jurnal baru.
    Route::middleware('role:admin,staff_aset')->group(function () {
        Route::get('conversions', [AcquisitionConversionController::class, 'index'])
            ->name('conversions.index');
        Route::get('acquisitions/{acquisitionItem}/convert', [AcquisitionConversionController::class, 'create'])
            ->name('conversions.create');
        Route::post('acquisitions/{acquisitionItem}/convert', [AcquisitionConversionController::class, 'store'])
            ->name('conversions.store');
    });

    // Pembayaran pemasok: hanya faktur kredit yang belum lunas.
    Route::middleware('role:admin,staff_aset')->group(function () {
        Route::get('vendor-payments', [VendorPaymentController::class, 'index'])
            ->name('vendor-payments.index');
        Route::get('vendor-payments/create/{acquisition}', [VendorPaymentController::class, 'create'])
            ->name('vendor-payments.create');
        Route::post('vendor-payments', [VendorPaymentController::class, 'store'])
            ->name('vendor-payments.store');
        Route::get('vendor-payments/{vendorPayment}', [VendorPaymentController::class, 'show'])
            ->name('vendor-payments.show');
    });

    // Catat pengeluaran pasca-perolehan: staf aset, teknisi, admin.
    // Pimpinan bersifat read-only (index & detail).
    Route::middleware('role:admin,staff_aset,teknisi')->group(function () {
        Route::get('post-acquisition-costs/create', [PostAcquisitionCostController::class, 'create'])
            ->name('post-acquisition-costs.create');
        Route::post('post-acquisition-costs', [PostAcquisitionCostController::class, 'store'])
            ->name('post-acquisition-costs.store');
    });

    Route::resource('post-acquisition-costs', PostAcquisitionCostController::class)
        ->only(['index', 'show'])
        ->parameters(['post-acquisition-costs' => 'post_acquisition_cost'])
        ->middleware('role:admin,staff_aset,pimpinan,teknisi');

    Route::get('depreciations', [DepreciationController::class, 'index'])->name('depreciations.index');
    Route::get('depreciations/create', [DepreciationController::class, 'create'])->name('depreciations.create');
    Route::post('depreciations', [DepreciationController::class, 'store'])->name('depreciations.store');
    Route::get('depreciations/{journal}', [DepreciationController::class, 'show'])
        ->whereNumber('journal')
        ->name('depreciations.show');

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('asset-card', [ReportController::class, 'assetCard'])->name('asset-card');
        Route::get('asset-card/export', [ReportController::class, 'exportAssetCardCsv'])->name('asset-card.export');
    });

    Route::get('impairments', [ImpairmentController::class, 'index'])->name('impairments.index');
    Route::get('impairment-reversals', [ImpairmentReversalController::class, 'index'])->name('impairment-reversals.index');
    Route::get('disposals', [AssetDisposalController::class, 'index'])->name('disposals.index');

    Route::middleware('role:admin,staff_aset')->group(function () {
        Route::get('impairments/create', [ImpairmentController::class, 'create'])->name('impairments.create');
        Route::post('impairments', [ImpairmentController::class, 'store'])->name('impairments.store');
        Route::get('impairment-reversals/create', [ImpairmentReversalController::class, 'create'])->name('impairment-reversals.create');
        Route::post('impairment-reversals', [ImpairmentReversalController::class, 'store'])->name('impairment-reversals.store');
        Route::get('disposals/create', [AssetDisposalController::class, 'create'])->name('disposals.create');
        Route::post('disposals', [AssetDisposalController::class, 'store'])->name('disposals.store');
    });

    Route::get('disposals/{disposal}', [AssetDisposalController::class, 'show'])
        ->whereNumber('disposal')
        ->name('disposals.show');
});
