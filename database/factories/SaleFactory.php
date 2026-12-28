<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    public function definition(): array
    {
        $total = fake()->numberBetween(20, 200) * 1000;
        $advance = fake()->numberBetween(2, 20) * 1000;
        $remaining = $total - $advance;
        $count = fake()->randomElement([6, 8, 10, 12]);
        $installment = (int) ceil($remaining / $count);
        $saleDate = fake()->dateTimeBetween('-8 months', '-1 month');
        $firstDue = (clone $saleDate)->modify('+1 month');

        return [
            'customer_id' => Customer::factory(),
            'guarantor_id' => Guarantor::factory(),
            'sale_date' => $saleDate->format('Y-m-d'),
            'item_name' => fake()->randomElement(['موٹر سائیکل', 'ایل ای ڈی ٹی وی', 'فریج', 'واشنگ مشین', 'موبائل فون']),
            'engine_chassis_number' => fake()->optional()->bothify('ENG-####??'),
            'total_amount' => $total,
            'advance_amount' => $advance,
            'remaining_amount' => $remaining,
            'installment_amount' => $installment,
            'number_of_installments' => $count,
            'first_due_date' => $firstDue->format('Y-m-d'),
            'due_day_of_month' => (int) $firstDue->format('j'),
            'late_penalty_percent' => 20,
            'status' => Sale::STATUS_ACTIVE,
            'notes' => null,
        ];
    }
}
