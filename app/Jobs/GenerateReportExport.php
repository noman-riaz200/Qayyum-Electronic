<?php

namespace App\Jobs;

use App\Exports\ReportExport;
use App\Services\ReportService;
use App\Support\ReportPdf;
use App\Support\ReportPeriod;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class GenerateReportExport implements ShouldQueue
{
    use Queueable;

    public int $timeout = 120;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public string $token,
        public string $report,
        public string $format,
        public string $from,
        public string $to,
        public string $preset,
        public array $filters = [],
    ) {}

    public function handle(ReportService $reports): void
    {
        $lock = Cache::lock('report_export_lock_'.$this->token, 180);

        if (! $lock->get()) {
            return;
        }

        try {
            $state = Cache::get($this->cacheKey());
            if (($state['status'] ?? '') === 'ready') {
                return;
            }

            $period = new ReportPeriod(
                Carbon::parse($this->from)->startOfDay(),
                Carbon::parse($this->to)->startOfDay(),
                $this->preset,
            );

            $fileName = $reports->fileName($this->report, $period, $this->format);
            $path = 'reports/'.$this->token.'.'.$this->format;

            if ($this->format === 'xlsx') {
                Excel::store(new ReportExport($this->report, $period, $this->filters), $path, 'local');
            } else {
                $pdf = ReportPdf::make($reports->build($this->report, $period, $this->filters), $this->report);
                Storage::disk('local')->put($path, $pdf->output());
            }

            Cache::put($this->cacheKey(), [
                'status' => 'ready',
                'path' => $path,
                'file_name' => $fileName,
                'format' => $this->format,
            ], now()->addHours(6));
        } finally {
            $lock->release();
        }
    }

    public function failed(): void
    {
        Cache::put($this->cacheKey(), [
            'status' => 'failed',
        ], now()->addHours(6));
    }

    private function cacheKey(): string
    {
        return 'report_export_'.$this->token;
    }
}
