<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class ShopkeeperSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('shop.shopkeeper_email');
        $password = (string) config('shop.shopkeeper_password');

        if ($email === '' || $password === '') {
            throw new RuntimeException('SHOPKEEPER_EMAIL and SHOPKEEPER_PASSWORD must be set in the .env file.');
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => (string) config('shop.shopkeeper_name', 'Shopkeeper'),
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );
    }
}
