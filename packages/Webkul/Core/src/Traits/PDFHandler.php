<?php

namespace Webkul\Core\Traits;

use ArPHP\I18N\Arabic;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use RuntimeException;

trait PDFHandler
{
    /** Download PDF. */
    protected function downloadPDF(string $html, ?string $fileName = null, bool $forceMpdf = false)
    {
        if (is_null($fileName)) {
            $fileName = Str::random(32);
        }

        if ($this->usesMpdf($forceMpdf)) {
            return response()->streamDownload(fn () => print ($this->renderPdfContent($html, $forceMpdf)), $fileName.'.pdf');
        }

        return $this->dompdfDocument($html)->download($fileName.'.pdf');
    }

    /** Raw PDF bytes, so an attachment renders through the same path as a download. */
    protected function renderPdfContent(string $html, bool $forceMpdf = false): string
    {
        if ($this->usesMpdf($forceMpdf)) {
            return $this->mpdfDocument($html)->Output('', 'S');
        }

        return $this->dompdfDocument($html)->output();
    }

    // Quotes force mPDF in every locale: dompdf fills a wrapped Arabic value's lines LTR, reading it backwards.
    protected function usesMpdf(bool $forceMpdf = false): bool
    {
        return $forceMpdf || in_array(app()->getLocale(), ['ar', 'he']);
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

        $shaped = '';
        $offset = 0;
        $length = strlen($html);

        while ($offset < $length) {
            $tagStart = strpos($html, '<', $offset);

            if ($tagStart === false) {
                return $shaped.$this->shapeTextNode(substr($html, $offset), $arabic);
            }

            $shaped .= $this->shapeTextNode(substr($html, $offset, $tagStart - $offset), $arabic);

            $tagEnd = $this->markupEnd($html, $tagStart);

            $tag = substr($html, $tagStart, $tagEnd - $tagStart + 1);

            $shaped .= $tag;
            $offset = $tagEnd + 1;

            // CSS and JS hold braces and quotes a shaper would reverse, and none of it is visible text.
            if (preg_match('/^<\s*(style|script)\b/i', $tag, $rawElement)) {
                $rawEnd = stripos($html, '</'.$rawElement[1], $offset);
                $rawEnd = $rawEnd === false ? $length : $rawEnd;

                $shaped .= substr($html, $offset, $rawEnd - $offset);
                $offset = $rawEnd;
            }
        }

        return $shaped;
    }

    // A tag ends at its first `>` outside a quoted attribute value, and `-->` closes a comment; a
    // document that never closes either is reported instead of being shipped unshaped.
    private function markupEnd(string $html, int $start): int
    {
        if (substr($html, $start, 4) === '<!--') {
            $end = strpos($html, '-->', $start + 4);

            if ($end === false) {
                throw new RuntimeException('PDF shaping found an unterminated comment.');
            }

            return $end + 2;
        }

        $quote = null;

        for ($i = $start + 1; $i < strlen($html); $i++) {
            $char = $html[$i];

            if ($quote !== null) {
                $quote = $char === $quote ? null : $quote;
            } elseif ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($char === '>') {
                return $i;
            }
        }

        throw new RuntimeException('PDF shaping found an unterminated tag, so the document cannot be walked.');
    }

    private function shapeTextNode(string $text, Arabic $arabic): string
    {
        if ($text === '') {
            return '';
        }

        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Blade escapes `&` to `&amp;` and the shaper reads that markup as letters, so the node is
        // decoded before shaping and re-escaped after.
        if (! preg_match('/^(\s*)(.*?)(\s*)$/su', $decoded, $parts)) {
            throw new RuntimeException('PDF shaping could not read a text node: '.preg_last_error_msg());
        }

        $arabicRuns = $arabic->arIdentify($parts[2]);

        if ($parts[2] === '' || $arabicRuns === []) {
            return $text;
        }

        // Per text node, not per Arabic run: utf8Glyphs only orders a run against its neighbours
        // inside one call, and a value split by a dash keeps the halves in reading order otherwise.
        $shaped = $arabic->utf8Glyphs($this->reorderNumbersInsideRuns($parts[2], $arabicRuns), PHP_INT_MAX, false);

        return $parts[1].htmlspecialchars($shaped, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').$parts[3];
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
