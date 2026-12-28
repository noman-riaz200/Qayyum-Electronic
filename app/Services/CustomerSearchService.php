<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Guarantor;
use App\Support\Phone;
use App\Support\UrduNormalizer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CustomerSearchService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(string $query, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $matches = $this->matches($query);
        $ids = $matches->pluck('customer_id')->unique()->values();

        $customers = $this->customerQuery()
            ->whereIn('id', $ids->all() ?: [0])
            ->when(($filters['balance'] ?? '') === 'yes', function (Builder $builder) {
                $builder->whereHas('sales', fn (Builder $sales) => $sales->whereIn('status', ['active', 'defaulted'])->where('remaining_amount', '>', 0));
            })
            ->when(($filters['balance'] ?? '') === 'no', function (Builder $builder) {
                $builder->whereDoesntHave('sales', fn (Builder $sales) => $sales->whereIn('status', ['active', 'defaulted'])->where('remaining_amount', '>', 0));
            })
            ->when(($filters['sales'] ?? '') === 'active', function (Builder $builder) {
                $builder->whereHas('sales', fn (Builder $sales) => $sales->where('status', 'active'));
            })
            ->when(($filters['sales'] ?? '') === 'completed', function (Builder $builder) {
                $builder->whereHas('sales', fn (Builder $sales) => $sales->where('status', 'completed'))
                    ->whereDoesntHave('sales', fn (Builder $sales) => $sales->where('status', 'active'));
            })
            ->when(! empty($filters['from']), function (Builder $builder) use ($filters) {
                $builder->whereIn('id', function ($query) use ($filters) {
                    $query->select('customer_id')
                        ->from('sales')
                        ->whereNull('deleted_at')
                        ->groupBy('customer_id')
                        ->havingRaw('max(sale_date) >= ?', [$filters['from']]);
                });
            })
            ->when(! empty($filters['to']), function (Builder $builder) use ($filters) {
                $builder->whereIn('id', function ($query) use ($filters) {
                    $query->select('customer_id')
                        ->from('sales')
                        ->whereNull('deleted_at')
                        ->groupBy('customer_id')
                        ->havingRaw('max(sale_date) <= ?', [$filters['to']]);
                });
            })
            ->orderBy('khata_number')
            ->paginate($perPage)
            ->withQueryString();

        $customers->setCollection(
            $customers->getCollection()->map(function (Customer $customer) use ($matches) {
                $match = $matches->firstWhere('customer_id', $customer->id);

                return [
                    'customer' => $customer,
                    'via_guarantor' => (bool) ($match['via_guarantor'] ?? false),
                    'guarantor_name' => $match['guarantor_name'] ?? null,
                ];
            })
        );

        return $customers;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function suggest(string $query, int $limit = 10): Collection
    {
        $matches = $this->matches($query)->take($limit);
        $ids = $matches->pluck('customer_id')->unique()->values();

        $customers = $this->customerQuery()
            ->whereIn('id', $ids->all() ?: [0])
            ->get()
            ->keyBy('id');

        return $matches->map(function (array $match) use ($customers) {
            $customer = $customers->get($match['customer_id']);
            if (! $customer) {
                return null;
            }

            return [
                'id' => $customer->id,
                'khata_number' => $customer->khata_number,
                'name' => $customer->name,
                'father_name' => $customer->father_name,
                'phone' => $customer->phone,
                'balance' => (int) ($customer->outstanding_balance ?? 0),
                'via_guarantor' => $match['via_guarantor'],
                'guarantor_name' => $match['guarantor_name'],
                'url' => route('customers.show', $customer),
            ];
        })->filter()->values();
    }

    /**
     * @return Collection<int, array{customer_id: int, via_guarantor: bool, guarantor_name: ?string}>
     */
    public function matches(string $query): Collection
    {
        $query = trim($query);
        if ($query === '') {
            return collect();
        }

        $digits = UrduNormalizer::digits($query);
        $compact = preg_replace('/[\s\-]+/', '', $query) ?? '';
        $results = collect();

        if ($compact !== '' && ctype_digit($compact)) {
            if (strlen($digits) === 13) {
                $results = $results->merge($this->customerFieldMatches('cnic', $digits, false));
                $results = $results->merge($this->guarantorFieldMatches('cnic', $digits));
            } elseif (str_starts_with($digits, '03') || str_starts_with($digits, '92')) {
                $phone = Phone::normalize($digits) ?? $digits;
                $needle = str_starts_with($phone, '03') ? $phone : $digits;
                $results = $results->merge($this->customerFieldMatches('phone', $needle, false));
                $results = $results->merge($this->guarantorFieldMatches('phone', $needle));
            } else {
                $results = $results->merge($this->customerFieldMatches('khata_number', $digits, false));
            }
        } else {
            $normalized = UrduNormalizer::normalize($query);
            $results = $results->merge($this->customerNameMatches($normalized));
            $results = $results->merge($this->guarantorNameMatches($normalized));
        }

        return $results->unique('customer_id')->values();
    }

    private function customerQuery(): Builder
    {
        return Customer::query()->withSum([
            'sales as outstanding_balance' => fn ($query) => $query->whereIn('status', ['active', 'defaulted']),
        ], 'remaining_amount');
    }

    /**
     * @return Collection<int, array{customer_id: int, via_guarantor: bool, guarantor_name: ?string}>
     */
    private function customerFieldMatches(string $column, string $value, bool $viaGuarantor): Collection
    {
        return Customer::query()
            ->where($column, 'like', '%'.$this->escapeLike($value).'%')
            ->limit(50)
            ->get(['id'])
            ->map(fn (Customer $customer) => [
                'customer_id' => $customer->id,
                'via_guarantor' => $viaGuarantor,
                'guarantor_name' => null,
            ]);
    }

    /**
     * @return Collection<int, array{customer_id: int, via_guarantor: bool, guarantor_name: ?string}>
     */
    private function customerNameMatches(string $normalized): Collection
    {
        return Customer::query()
            ->where(function (Builder $query) use ($normalized) {
                $like = '%'.$this->escapeLike($normalized).'%';
                $query->where('name_normalized', 'like', $like)
                    ->orWhere('father_name_normalized', 'like', $like);
            })
            ->limit(50)
            ->get(['id'])
            ->map(fn (Customer $customer) => [
                'customer_id' => $customer->id,
                'via_guarantor' => false,
                'guarantor_name' => null,
            ]);
    }

    /**
     * @return Collection<int, array{customer_id: int, via_guarantor: bool, guarantor_name: ?string}>
     */
    private function guarantorFieldMatches(string $column, string $value): Collection
    {
        return $this->guarantorMatches(
            Guarantor::query()->where($column, 'like', '%'.$this->escapeLike($value).'%')->limit(50)->get()
        );
    }

    /**
     * @return Collection<int, array{customer_id: int, via_guarantor: bool, guarantor_name: ?string}>
     */
    private function guarantorNameMatches(string $normalized): Collection
    {
        return $this->guarantorMatches(
            Guarantor::query()->where('name_normalized', 'like', '%'.$this->escapeLike($normalized).'%')->limit(50)->get()
        );
    }

    /**
     * @param  Collection<int, Guarantor>  $guarantors
     * @return Collection<int, array{customer_id: int, via_guarantor: bool, guarantor_name: ?string}>
     */
    private function guarantorMatches(Collection $guarantors): Collection
    {
        $rows = collect();

        foreach ($guarantors as $guarantor) {
            $guarantor->load('customers');
            foreach ($guarantor->customers as $customer) {
                $rows->push([
                    'customer_id' => $customer->id,
                    'via_guarantor' => true,
                    'guarantor_name' => $guarantor->name,
                ]);
            }
        }

        return $rows;
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
