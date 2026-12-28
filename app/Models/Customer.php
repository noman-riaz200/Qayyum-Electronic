<?php

namespace App\Models;

use App\Support\UrduNormalizer;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'khata_number',
    'name',
    'father_name',
    'cnic',
    'phone',
    'address',
    'occupation',
    'shop_or_work_address',
    'notes',
])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Customer $customer) {
            $customer->name_normalized = UrduNormalizer::normalize($customer->name);
            $customer->father_name_normalized = UrduNormalizer::normalize($customer->father_name);
        });
    }

    public function guarantors(): BelongsToMany
    {
        return $this->belongsToMany(Guarantor::class)->withTimestamps();
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Sum of remaining balances on sales that are still open.
     */
    public function totalOutstandingBalance(): int
    {
        if ($this->relationLoaded('sales')) {
            return (int) $this->sales
                ->whereIn('status', ['active', 'defaulted'])
                ->sum('remaining_amount');
        }

        return (int) $this->sales()
            ->whereIn('status', ['active', 'defaulted'])
            ->sum('remaining_amount');
    }

    public function hasOutstandingBalance(): bool
    {
        return $this->totalOutstandingBalance() > 0;
    }

    /**
     * Next unused khata number, based on numeric khata values.
     */
    public static function nextKhataNumber(): string
    {
        $max = static::withTrashed()
            ->pluck('khata_number')
            ->map(fn (string $number) => (int) preg_replace('/\D+/', '', $number))
            ->max();

        return (string) (($max ?: 0) + 1);
    }
}
