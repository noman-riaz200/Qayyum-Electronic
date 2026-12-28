<?php

namespace App\View\Composers;

use App\Services\DashboardService;
use Illuminate\View\View;

class AlertBellComposer
{
    public function __construct(private DashboardService $dashboard) {}

    public function compose(View $view): void
    {
        $view->with('alertBell', $this->dashboard->alertBell());
    }
}
