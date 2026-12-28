<?php

namespace App\Models;

use Database\Factories\InstallmentScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sale_id',
    'installment_number',
    'due_date',
    'amount_due',
    'amount_paid',
    'status',
])]
class InstallmentSchedule extends Model
{
    /** @use HasFactory<InstallmentScheduleFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_PAID = 'paid';

    public const STATUS_RETURNED = 'returned';

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'installment_number' => 'integer',
            'amount_due' => 'integer',
            'amount_paid' => 'integer',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function remainingDue(): int
    {
        return max(0, (int) $this->amount_due - (int) $this->amount_paid);
    }

    public function isFullyPaid(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_RETURNED], true)
            || $this->remainingDue() === 0;
    }
}
