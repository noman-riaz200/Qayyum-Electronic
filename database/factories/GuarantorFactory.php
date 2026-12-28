<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Guarantor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guarantor>
 */
class GuarantorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'name' => fake()->name(),
            'father_name' => fake()->name('male'),
            'cnic' => fake()->numerify('3############'),
            'phone' => '03'.fake()->numerify('#########'),
            'address' => fake()->address(),
            'occupation' => fake()->jobTitle(),
            'work_address' => fake()->streetAddress(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Guarantor $guarantor) {
            $guarantor->customers()->syncWithoutDetaching([$guarantor->customer_id]);
        });
    }
}
