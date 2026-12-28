<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'sale_id',
    'customer_id',
    'user_id',
    'return_date',
    'reason',
    'original_total',
    'original_paid_amount',
    'outstanding_before_return',
    'refund_amount',
    'refund_status',
    'refund_paid_at',
])]
class PurchaseReturn extends Model
{
    use SoftDeletes;

    public const REFUND_PENDING = 'pending';

    public const REFUND_PAID = 'paid';

    public const REFUND_NOT_APPLICABLE = 'not_applicable';

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'refund_paid_at' => 'datetime',
            'original_total' => 'integer',
            'original_paid_amount' => 'integer',
            'outstanding_before_return' => 'integer',
            'refund_amount' => 'integer',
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

    public function isRefundPending(): bool
    {
        return $this->refund_status === self::REFUND_PENDING;
    }

    public function refundStatusLabel(): string
    {
        return match ($this->refund_status) {
            self::REFUND_PAID => 'Refund paid',
            self::REFUND_NOT_APPLICABLE => 'No refund required',
            default => 'Refund pending',
        };
    }
}
