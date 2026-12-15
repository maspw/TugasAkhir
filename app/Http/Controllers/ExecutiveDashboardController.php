<?php

namespace App\Http\Controllers;

use App\Services\ExecutiveDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExecutiveDashboardController extends Controller
{
    public function __construct(
        private readonly ExecutiveDashboardService $executiveService
    ) {}

    public function index(Request $request): View
    {
        $tenantId = auth()->user()->tenant_id;
        $year = (int) $request->query('year', now()->year);

        $summary = $this->executiveService->getExecutiveSummary($tenantId, $year);
        $availableYears = range(now()->year, now()->year - 4);

        return view('dashboard.executive', compact('summary', 'availableYears'));
    }
}
