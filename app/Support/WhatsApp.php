<?php

namespace App\Support;

use App\Models\Setting;

class WhatsApp
{
    public const DEFAULT_MESSAGE = 'Assalam o Alaikum {customer_name}, this is a reminder from Al Qayyum Electronics: your installment of Rs. {amount} is due on {due_date}. Please pay on time. Thank you.';

    public static function reminderUrl(?string $phone, string $customerName, int $amount, string $dueDate): ?string
    {
        $international = Phone::international($phone);
        if ($international === null) {
            return null;
        }

        $message = self::reminder($customerName, $amount, $dueDate);

        return 'https://wa.me/'.$international.'?text='.rawurlencode($message);
    }

    public static function reminder(string $customerName, int $amount, string $dueDate): string
    {
        $template = (string) Setting::getValue('whatsapp_message', self::DEFAULT_MESSAGE);

        return strtr($template, [
            '{customer_name}' => $customerName,
            '{amount}' => (string) $amount,
            '{due_date}' => $dueDate,
        ]);
    }
}
