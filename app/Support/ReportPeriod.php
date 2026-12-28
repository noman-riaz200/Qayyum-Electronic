<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

class ReportPeriod
{
    public function __construct(
        public readonly CarbonInterface $from,
        public readonly CarbonInterface $to,
        public readonly string $preset,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $preset = (string) $request->query('preset', 'this_month');
        $today = now()->startOfDay();

        [$from, $to] = match ($preset) {
            'today' => [$today->copy(), $today->copy()],
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
            'this_week' => [$today->copy()->startOfWeek(Carbon::MONDAY), $today->copy()->endOfWeek(Carbon::SUNDAY)],
            'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'this_year' => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
            'last_year' => [$today->copy()->subYear()->startOfYear(), $today->copy()->subYear()->endOfYear()],
            'last_10_years' => [$today->copy()->subYears(10)->startOfDay(), $today->copy()],
            'custom' => [
                Carbon::parse((string) $request->query('from', $today->toDateString()))->startOfDay(),
                Carbon::parse((string) $request->query('to', $today->toDateString()))->startOfDay(),
            ],
            default => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
        };

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy(), $from->copy()];
        }

        return new self($from, $to, $preset === '' ? 'this_month' : $preset);
    }

    public function fromDate(): string
    {
        return $this->from->toDateString();
    }

    public function toDate(): string
    {
        return $this->to->toDateString();
    }

    public function label(): string
    {
        return Format::date($this->from).' to '.Format::date($this->to);
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    public function isLarge(): bool
    {
        return $this->days() > 366;
    }

    /**
     * @return array<string, string>
     */
    public function query(): array
    {
        return [
            'preset' => $this->preset,
            'from' => $this->fromDate(),
            'to' => $this->toDate(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function presets(): array
    {
        return [
            'today' => 'Today',
            'yesterday' => 'Yesterday',
            'this_week' => 'This week',
            'this_month' => 'This month',
            'last_month' => 'Last month',
            'this_year' => 'This year',
            'last_year' => 'Last year',
            'last_10_years' => 'Last 10 years',
        ];
    }
}
