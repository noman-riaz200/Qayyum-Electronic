<?php

namespace Database\Factories;

use App\Models\InstallmentSchedule;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InstallmentSchedule>
 */
class InstallmentScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sale_id' => Sale::factory(),
            'installment_number' => 1,
            'due_date' => now()->addMonth()->toDateString(),
            'amount_due' => 5000,
            'amount_paid' => 0,
            'status' => InstallmentSchedule::STATUS_PENDING,
        ];
    }
}
