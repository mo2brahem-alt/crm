<?php

namespace App\Http\Controllers;

use App\Services\DashboardAnalyticsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analyticsService,
    ) {
    }

    public function index(Request $request): Response
    {
        $period = $this->analyticsService->normalizePeriod((string) $request->string('period'));

        return Inertia::render('Dashboard', $this->analyticsService->build(
            visibleClientId: $this->visibleClientId(),
            period: $period,
            isClientPortal: $this->isClientPortalUser(),
        ));
    }
}
