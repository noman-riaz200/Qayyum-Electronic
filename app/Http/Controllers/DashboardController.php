<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use App\Services\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard, BackupService $backups): View
    {
        $days = $dashboard->upcomingDays($request->query('days', DashboardService::DEFAULT_UPCOMING_DAYS));
        $summary = $dashboard->summary();

        return view('dashboard', [
            'summary' => $summary,
            'dueToday' => $dashboard->dueToday(),
            'overdueSales' => $dashboard->overdueSales(),
            'upcoming' => $dashboard->upcoming($days),
            'upcomingDays' => $days,
            'upcomingOptions' => DashboardService::upcomingDayOptions(),
            'showDailyAlert' => $request->cookie('daily_due_alert') !== now()->toDateString(),
            'latestBackup' => $backups->latest(),
            'backupStale' => $backups->isStale(),
            'recentPayments' => $dashboard->recentPayments(),
            'recentSales' => $dashboard->recentSales(),
        ]);
    }

    public function dismissAlert(): RedirectResponse
    {
        return back()->withCookie(cookie('daily_due_alert', now()->toDateString(), 60 * 24));
    }
}
