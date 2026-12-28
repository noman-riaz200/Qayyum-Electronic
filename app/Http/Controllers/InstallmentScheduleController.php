<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateInstallmentScheduleRequest;
use App\Models\ActivityLog;
use App\Models\Sale;
use App\Services\ActivityLogger;
use App\Services\InstallmentScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class InstallmentScheduleController extends Controller
{
    public function update(
        UpdateInstallmentScheduleRequest $request,
        Sale $sale,
        InstallmentScheduleService $schedules,
        ActivityLogger $activity,
    ): RedirectResponse {
        $change = $schedules->reschedule(
            $sale,
            $request->integer('remaining_installment_count'),
            $request->validated('note')
        );

        $activity->record(
            ActivityLog::SCHEDULE_RECALCULATED,
            'Remaining installment schedule changed from '
                .$change->old_remaining_count.' to '.$change->new_remaining_count
                .' installments — '.Str::limit($change->note, 120),
            $change
        );

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', 'The remaining installment schedule was recalculated.');
    }
}
