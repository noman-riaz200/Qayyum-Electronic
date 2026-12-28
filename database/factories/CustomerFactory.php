<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'khata_number' => (string) fake()->unique()->numberBetween(100, 9999),
            'name' => fake()->name(),
            'father_name' => fake()->name('male'),
            'cnic' => fake()->unique()->numerify('3############'),
            'phone' => '03'.fake()->unique()->numerify('#########'),
            'address' => fake()->address(),
            'occupation' => fake()->jobTitle(),
            'shop_or_work_address' => fake()->streetAddress(),
            'notes' => null,
        ];
    }
}
