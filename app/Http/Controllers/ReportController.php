<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Jobs\GenerateReportExport;
use App\Models\Setting;
use App\Services\ReportService;
use App\Support\ReportPdf;
use App\Support\ReportPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $period = ReportPeriod::fromRequest($request);

        return view('reports.index', [
            'period' => $period,
            'reports' => ReportService::reports(),
        ]);
    }

    public function show(Request $request, string $report, ReportService $reports): View
    {
        $this->assertReport($report);
        $period = ReportPeriod::fromRequest($request);
        $filters = $this->filters($request);

        return view('reports.show', [
            'report' => $report,
            'period' => $period,
            'filters' => $filters,
            'data' => $reports->build($report, $period, $filters),
        ]);
    }

    public function print(Request $request, string $report, ReportService $reports): View
    {
        $this->assertReport($report);
        $period = ReportPeriod::fromRequest($request);
        $filters = $this->filters($request);

        return view('reports.print', [
            'report' => $report,
            'period' => $period,
            'data' => $reports->build($report, $period, $filters),
            'shopName' => Setting::getValue('shop_name', 'Al Qayyum Electronics'),
            'printedAt' => now(),
        ]);
    }

    public function excel(Request $request, string $report, ReportService $reports): BinaryFileResponse|RedirectResponse
    {
        return $this->download($request, $report, 'xlsx', $reports);
    }

    public function pdf(Request $request, string $report, ReportService $reports): Response|RedirectResponse
    {
        return $this->download($request, $report, 'pdf', $reports);
    }

    public function exportStatus(string $token): View|StreamedResponse
    {
        $state = Cache::get('report_export_'.$token);

        if (($state['status'] ?? '') === 'ready' && Storage::disk('local')->exists($state['path'])) {
            return Storage::disk('local')->download($state['path'], $state['file_name']);
        }

        return view('reports.preparing', [
            'token' => $token,
            'state' => $state,
        ]);
    }

    public function exportBuild(string $token): RedirectResponse
    {
        $state = Cache::get('report_export_'.$token);

        if (($state['status'] ?? '') === 'preparing' && isset($state['job'])) {
            GenerateReportExport::dispatchSync(...$state['job']);
        }

        return redirect()->route('reports.export', $token);
    }

    private function download(Request $request, string $report, string $format, ReportService $reports): BinaryFileResponse|Response|RedirectResponse
    {
        $this->assertReport($report);
        $period = ReportPeriod::fromRequest($request);
        $filters = $this->filters($request);
        $fileName = $reports->fileName($report, $period, $format);

        if ($period->isLarge()) {
            $token = (string) Str::uuid();
            $job = [$token, $report, $format, $period->fromDate(), $period->toDate(), $period->preset, $filters];

            Cache::put('report_export_'.$token, [
                'status' => 'preparing',
                'job' => $job,
            ], now()->addHours(6));

            GenerateReportExport::dispatch(...$job);

            return redirect()->route('reports.export', $token);
        }

        if ($format === 'xlsx') {
            return Excel::download(new ReportExport($report, $period, $filters), $fileName);
        }

        return ReportPdf::make($reports->build($report, $period, $filters), $report)->download($fileName);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return [
            'days' => $request->integer('days'),
            'customer_id' => $request->integer('customer_id'),
        ];
    }

    private function assertReport(string $report): void
    {
        abort_unless(array_key_exists($report, ReportService::reports()), 404);
    }
}
