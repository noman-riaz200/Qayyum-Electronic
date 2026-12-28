<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sale_id',
    'customer_id',
    'customer_name',
    'user_id',
    'old_remaining_count',
    'new_remaining_count',
    'old_installment_amount',
    'new_installment_amount',
    'remaining_balance',
    'paid_installments_preserved',
    'note',
])]
class InstallmentScheduleChange extends Model
{
    protected function casts(): array
    {
        return [
            'old_remaining_count' => 'integer',
            'new_remaining_count' => 'integer',
            'old_installment_amount' => 'integer',
            'new_installment_amount' => 'integer',
            'remaining_balance' => 'integer',
            'paid_installments_preserved' => 'integer',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
