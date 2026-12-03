<?php

namespace Webkul\Core\Traits;

use ArPHP\I18N\Arabic;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Mpdf\Mpdf;

trait PDFHandler
{
    /** Download PDF. */
    protected function downloadPDF(string $html, ?string $fileName = null)
    {
        if (is_null($fileName)) {
            $fileName = Str::random(32);
        }

        if ($this->usesMpdf()) {
            return response()->streamDownload(fn () => print ($this->renderPdfContent($html)), $fileName.'.pdf');
        }

        return $this->dompdfDocument($html)->download($fileName.'.pdf');
    }

    /** Raw PDF bytes, so an attachment renders through the same path as a download. */
    protected function renderPdfContent(string $html): string
    {
        if ($this->usesMpdf()) {
            return $this->mpdfDocument($html)->Output('', 'S');
        }

        return $this->dompdfDocument($html)->output();
    }

    protected function usesMpdf(): bool
    {
        return in_array(app()->getLocale(), ['ar', 'he']);
    }

    /** mPDF shapes and orders Arabic itself; glyph forms here would reverse it twice. */
    private function mpdfDocument(string $html): Mpdf
    {
        $mPDF = new Mpdf([
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
        ]);

        $mPDF->SetDirectionality(app()->getLocale());

        $mPDF->SetDisplayMode('fullpage');

        $mPDF->WriteHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));

        return $mPDF;
    }

    /** dompdf joins and orders nothing, so every Arabic value is shaped here first. */
    private function dompdfDocument(string $html)
    {
        $html = $this->adjustArabicAndPersianContent($html);

        return Pdf::loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'))
            ->setPaper('A4', 'portrait')
            ->set_option('defaultFont', 'Courier');
    }

    /** Rewrite every Arabic text node as shaped glyphs in visual order. */
    protected function adjustArabicAndPersianContent(string $html)
    {
        $arabic = new Arabic;

        // Per text node, not per Arabic run: utf8Glyphs only orders a run against its neighbours
        // inside one call, and a value split by a dash keeps the halves in reading order otherwise.
        return preg_replace_callback('/>([^<]+)</', function ($match) use ($arabic) {
            $text = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

            // Blade escapes `&` to `&amp;` and the shaper reads that markup as letters, so the
            // node is decoded before shaping and re-escaped after.
            if (! $arabic->arIdentify($text)) {
                return $match[0];
            }

            // arPHP reads direction from the first character it gets, so a value's indentation must
            // stay outside the call or the whole node is shaped left-to-right and never reordered.
            preg_match('/^(\s*)(.*?)(\s*)$/su', $text, $parts);

            return '>'.$parts[1].htmlspecialchars($arabic->utf8Glyphs($parts[2], PHP_INT_MAX, false), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').$parts[3].'<';
        }, $html) ?? $html;
    }
}
