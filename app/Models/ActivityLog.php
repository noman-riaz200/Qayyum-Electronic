<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'action',
    'description',
    'subject_type',
    'subject_id',
])]
class ActivityLog extends Model
{
    public const SALE_CREATED = 'sale_created';

    public const PAYMENT_TAKEN = 'payment_taken';

    public const PAYMENT_REVERSED = 'payment_reversed';

    public const PURCHASE_RETURNED = 'purchase_returned';

    public const REFUND_PAID = 'refund_paid';

    public const SCHEDULE_RECALCULATED = 'schedule_recalculated';

    public const CUSTOMER_EDITED = 'customer_edited';

    public const CUSTOMER_DELETED = 'customer_deleted';

    public const BACKUP_MADE = 'backup_made';

    public const BACKUP_RESTORED = 'backup_restored';

    public const SETTINGS_CHANGED = 'settings_changed';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::SALE_CREATED => 'Sale created',
            self::PAYMENT_TAKEN => 'Payment received',
            self::PAYMENT_REVERSED => 'Payment reversed',
            self::PURCHASE_RETURNED => 'Purchase returned',
            self::REFUND_PAID => 'Refund paid',
            self::SCHEDULE_RECALCULATED => 'Installment schedule changed',
            self::CUSTOMER_EDITED => 'Customer updated',
            self::CUSTOMER_DELETED => 'Customer deleted',
            self::BACKUP_MADE => 'Backup created',
            self::BACKUP_RESTORED => 'Backup restored',
            self::SETTINGS_CHANGED => 'Settings changed',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return self::labels()[$this->action] ?? $this->action;
    }
}
