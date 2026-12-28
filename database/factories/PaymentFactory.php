<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sale_id' => Sale::factory(),
            'customer_id' => Customer::factory(),
            'payment_date' => now()->toDateString(),
            'receipt_number' => 'R-'.fake()->unique()->numerify('######'),
            'amount_paid' => fake()->numberBetween(1, 20) * 1000,
            'balance_after' => 0,
            'payment_type' => Payment::TYPE_INSTALLMENT,
            'notes' => null,
        ];
    }
}
