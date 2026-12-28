<?php

namespace App\Models;

use App\Services\ReceiptNumberService;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'sale_id',
    'customer_id',
    'payment_date',
    'receipt_number',
    'amount_paid',
    'balance_after',
    'payment_type',
    'payment_method',
    'transaction_id',
    'notes',
    'reversed_at',
    'reversal_reason',
    'reverses_payment_id',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_ADVANCE = 'advance';

    public const TYPE_INSTALLMENT = 'installment';

    public const TYPE_PENALTY = 'penalty';

    public const TYPE_OTHER = 'other';

    public const TYPE_REVERSAL = 'reversal';

    public const METHOD_CASH = 'cash';

    public const METHOD_BANK_TRANSFER = 'bank_transfer';

    public const METHOD_JAZZCASH = 'jazzcash';

    public const METHOD_EASYPAISA = 'easypaisa';

    public const METHOD_SADAPAY_NAYAPAY = 'sadapay_nayapay';

    public const METHOD_CHEQUE = 'cheque';

    public const METHOD_CARD = 'card';

    public const METHOD_OTHER = 'other';

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount_paid' => 'integer',
            'balance_after' => 'integer',
            'reversed_at' => 'datetime',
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

    public function reversedPayment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_payment_id');
    }

    public function isReversed(): bool
    {
        return $this->reversed_at !== null;
    }

    public static function methodLabels(): array
    {
        return [
            self::METHOD_CASH => 'Cash',
            self::METHOD_BANK_TRANSFER => 'Bank Transfer',
            self::METHOD_JAZZCASH => 'JazzCash',
            self::METHOD_EASYPAISA => 'EasyPaisa',
            self::METHOD_SADAPAY_NAYAPAY => 'SadaPay / NayaPay',
            self::METHOD_CHEQUE => 'Cheque',
            self::METHOD_CARD => 'Card',
            self::METHOD_OTHER => 'Other',
        ];
    }

    public function paymentMethodLabel(): string
    {
        return self::methodLabels()[$this->payment_method] ?? '—';
    }

    public function reducesBalance(): bool
    {
        return in_array($this->payment_type, [self::TYPE_ADVANCE, self::TYPE_INSTALLMENT], true)
            && ! $this->isReversed();
    }

    /**
     * Next receipt number in running order, using the prefix from settings.
     */
    public static function nextReceiptNumber(): string
    {
        return app(ReceiptNumberService::class)->next();
    }
}
