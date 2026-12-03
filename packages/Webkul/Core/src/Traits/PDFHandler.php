<?php

namespace Webkul\Core\Traits;

use ArPHP\I18N\Arabic;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Mpdf\Mpdf;

trait PDFHandler
{
    /**
     * Download PDF.
     *
     * @return Response
     */
    protected function downloadPDF(string $html, ?string $fileName = null)
    {
        if (is_null($fileName)) {
            $fileName = Str::random(32);
        }

        $usesMpdf = in_array($direction = app()->getLocale(), ['ar', 'he']);

        if (! $usesMpdf) {
            // dompdf joins and orders nothing, so every Arabic value is rewritten as visual-order
            // glyph forms here -- after the entity conversion below it matches no Arabic bytes.
            $html = $this->adjustArabicAndPersianContent($html);
        }

        $html = mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8');

        if ($usesMpdf) {
            $mPDF = new Mpdf([
                'margin_left' => 0,
                'margin_right' => 0,
                'margin_top' => 0,
                'margin_bottom' => 0,
            ]);

            $mPDF->SetDirectionality($direction);

            $mPDF->SetDisplayMode('fullpage');

            // mPDF shapes and orders Arabic itself; glyph forms here would reverse it twice.
            $mPDF->WriteHTML($html);

            return response()->streamDownload(fn () => print ($mPDF->Output('', 'S')), $fileName.'.pdf');
        }

        return Pdf::loadHTML($html)
            ->setPaper('A4', 'portrait')
            ->set_option('defaultFont', 'Courier')
            ->download($fileName.'.pdf');
    }

    /** Rewrite every Arabic text node as shaped glyphs in visual order. */
    protected function adjustArabicAndPersianContent(string $html)
    {
        $arabic = new Arabic;

        // Per text node, not per Arabic run: utf8Glyphs only orders a run against its neighbours
        // inside one call, and a value split by a dash keeps the halves in reading order otherwise.
        return preg_replace_callback('/>([^<]+)</', function ($match) use ($arabic) {
            if (! $arabic->arIdentify($match[1])) {
                return $match[0];
            }

            // arPHP reads direction from the first character it gets, so a value's indentation must
            // stay outside the call or the whole node is shaped left-to-right and never reordered.
            preg_match('/^(\s*)(.*?)(\s*)$/su', $match[1], $parts);

            return '>'.$parts[1].$arabic->utf8Glyphs($parts[2], PHP_INT_MAX, false).$parts[3].'<';
        }, $html) ?? $html;
    }
}
