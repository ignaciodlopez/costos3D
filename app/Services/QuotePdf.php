<?php

namespace App\Services;

use App\Models\Quote;
use App\Support\NativeRuntime;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Native\Desktop\Facades\System;

/**
 * Genera el PDF de una cotización.
 *
 * En la app de escritorio usa el motor de Chromium (System::printToPDF), que
 * respeta el CSS moderno y las fuentes de Windows. En el navegador o en los
 * tests, donde Electron no está disponible, usa dompdf.
 */
class QuotePdf
{
    public function render(Quote $quote, bool $detailed): string
    {
        $html = view('pdf.quote', ['quote' => $quote, 'detailed' => $detailed])->render();

        if (NativeRuntime::isRunning()) {
            $pdf = base64_decode(System::printToPDF($html, [
                'pageSize' => 'A4',
                'printBackground' => true,
                // En pulgadas (Electron 20+): equivalen a los márgenes de @page de la plantilla.
                'margins' => ['top' => 0.33, 'bottom' => 0.33, 'left' => 0.42, 'right' => 0.42],
            ]), true);

            if ($pdf !== false && $pdf !== '') {
                return $pdf;
            }
        }

        return Pdf::loadHTML($html)->setPaper('a4')->output();
    }

    public function filename(Quote $quote, bool $detailed): string
    {
        return sprintf(
            'cotizacion-%s-%s%s.pdf',
            $quote->number(),
            Str::slug($quote->part_name) ?: 'pieza',
            $detailed ? '-detalle' : ''
        );
    }
}
