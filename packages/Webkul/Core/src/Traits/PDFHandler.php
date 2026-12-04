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

            $arabicRuns = $arabic->arIdentify($parts[2]);

            $shaped = $arabic->utf8Glyphs($this->reorderNumbersInsideRuns($parts[2], $arabicRuns), PHP_INT_MAX, false);

            return '>'.$parts[1].htmlspecialchars($shaped, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').$parts[3].'<';
        }, $html) ?? $html;
    }

    // Inside an Arabic run the shaper reverses the digit groups and separators of a number, so the
    // same reversal is applied first: it is its own inverse and leaves `87,500.00` in logical order.
    private function reorderNumbersInsideRuns(string $text, array $arabicRuns): string
    {
        if (! preg_match_all('/\d+(?:[.,]\d+)+/', $text, $numbers, PREG_OFFSET_CAPTURE)) {
            return $text;
        }

        foreach ($numbers[0] as [$number, $offset]) {
            for ($i = 0; $i < count($arabicRuns); $i += 2) {
                if ($offset < $arabicRuns[$i] || $offset + strlen($number) > $arabicRuns[$i + 1]) {
                    continue;
                }

                preg_match_all('/\d+|[.,]/', $number, $tokens);

                // Swapping digit and separator order keeps the length, so the offsets stay valid.
                $text = substr_replace($text, implode('', array_reverse($tokens[0])), $offset, strlen($number));

                break;
            }
        }

        return $text;
    }
}
