<?php

use App\Http\Controllers\AcquisitionController;
use App\Http\Controllers\AssetCategoryController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChartOfAccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepreciationController;
use App\Http\Controllers\PostAcquisitionCostController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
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

    Route::resource('assets', AssetController::class)
        ->only(['index', 'show']);

    Route::resource('acquisitions', AcquisitionController::class)
        ->only(['index', 'create', 'store', 'show']);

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
});
