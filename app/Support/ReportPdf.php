<?php

namespace App\Support;

use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;

class ReportPdf
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function make(array $data, string $report): DomPdf
    {
        $pdf = Pdf::loadView('reports.pdf', [
            'data' => $data,
            'shopName' => Setting::getValue('shop_name', 'Al Qayyum Electronics'),
            'printedAt' => now(),
            'fontPath' => public_path('fonts/NotoNastaliqUrdu.ttf'),
        ])->setPaper('a4', $report === 'customer' ? 'portrait' : 'landscape');

        $pdf->getDomPDF()->setCallbacks([
            [
                'event' => 'end_document',
                'f' => function (int $pageNumber, int $pageCount, $canvas, $fontMetrics): void {
                    $font = $fontMetrics->getFont('DejaVu Sans');
                    $canvas->text(
                        $canvas->get_width() - 90,
                        $canvas->get_height() - 24,
                        $pageNumber.' / '.$pageCount,
                        $font,
                        9
                    );
                },
            ],
        ]);

        return $pdf;
    }
}
