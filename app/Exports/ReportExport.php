<?php

namespace App\Exports;

use App\Services\ReportService;
use App\Support\ReportPeriod;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportExport implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithEvents, WithHeadings, WithStyles, WithTitle
{
    /**
     * @var array<string, mixed>|null
     */
    private ?array $data = null;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        private string $report,
        private ReportPeriod $period,
        private array $filters = [],
    ) {}

    public function collection(): Collection
    {
        $data = $this->data();
        $rows = collect($data['rows'] ?? []);

        if (! empty($data['totals_row'])) {
            $rows->push($data['totals_row']);
        }

        return $rows;
    }

    public function headings(): array
    {
        return $this->data()['headings'] ?? [];
    }

    public function title(): string
    {
        return mb_substr(ReportService::reports()[$this->report] ?? 'Report', 0, 31);
    }

    public function columnFormats(): array
    {
        $formats = [];

        foreach ($this->data()['money_columns'] ?? [] as $index) {
            $formats[$this->columnLetter((int) $index)] = NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1;
        }

        return $formats;
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->setRightToLeft(false);

        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                if (empty($this->data()['totals_row'])) {
                    return;
                }

                $lastRow = $event->sheet->getHighestRow();
                $event->sheet->getStyle($lastRow)->getFont()->setBold(true);
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        return $this->data ??= app(ReportService::class)->build($this->report, $this->period, $this->filters);
    }

    private function columnLetter(int $index): string
    {
        return chr(ord('A') + $index);
    }
}
