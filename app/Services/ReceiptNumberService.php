<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class ReceiptNumberService
{
    /**
     * Preview the next receipt number without reserving it.
     */
    public function peek(): string
    {
        $last = (int) (DB::table('receipt_sequences')->where('id', 1)->value('last_number') ?? 0);

        return $this->format($last + 1);
    }

    /**
     * Reserve the next receipt number. Must run inside a transaction.
     */
    public function next(): string
    {
        $row = DB::table('receipt_sequences')->where('id', 1)->lockForUpdate()->first();

        if (! $row) {
            DB::table('receipt_sequences')->insert([
                'id' => 1,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $row = DB::table('receipt_sequences')->where('id', 1)->lockForUpdate()->first();
        }

        $next = ((int) $row->last_number) + 1;

        DB::table('receipt_sequences')->where('id', 1)->update([
            'last_number' => $next,
            'updated_at' => now(),
        ]);

        return $this->format($next);
    }

    private function format(int $number): string
    {
        $prefix = Setting::getValue('receipt_prefix', 'R-');

        return $prefix.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }
}
