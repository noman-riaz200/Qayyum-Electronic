<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'shop_name' => 'Al Qayyum Electronics',
            'shop_address' => 'Multan, Pakistan',
            'shop_phones' => '0300-0000000',
            'shop_whatsapp' => '03030394000',
            'default_penalty_percent' => '20',
            'receipt_prefix' => 'R-',
            // Default agreement text. The shop owner should review and edit this.
            'agreement_terms' => implode("\n", [
                '[Sample text — the shop owner should read and edit this]',
                'This agreement is between Al Qayyum Electronics, Multan, and the buyer.',
                '1. The buyer will pay each installment on the due date every month.',
                '2. If an installment is late, the late penalty percent recorded on this sale may be collected.',
                '3. The goods remain the property of the shop until the full amount is paid.',
                '4. The guarantor is equally responsible with the buyer.',
                '5. If an installment is not paid, the shop has the right to take the goods back.',
            ]),
            'whatsapp_message' => 'Assalam o Alaikum {customer_name}, this is a reminder from Al Qayyum Electronics: your installment of Rs. {amount} is due on {due_date}. Please pay on time. Thank you.',
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
