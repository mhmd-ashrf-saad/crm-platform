<?php

use Smalot\PdfParser\Parser;
use Webkul\Core\Traits\PDFHandler;

// The text layer, not the markup: the number printed reversed while the HTML handed to dompdf looked right.
function numberOrderPdfText(string $value): string
{
    $html = '<html><head><style>* { font-family: "DejaVu Sans"; }</style></head><body><p>'
        .htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8')
        .'</p></body></html>';

    app()->setLocale('en');

    $renderer = new class
    {
        use PDFHandler;

        public function bytes(string $html): string
        {
            return $this->downloadPDF($html, 'pdf-number-order')->getContent();
        }
    };

    return (new Parser)->parseContent($renderer->bytes($html))->getText();
}

it('keeps a grouped number in logical order when an Arabic run surrounds it', function () {
    // Measured before the fix: `utf8Glyphs` printed this as `00.500,87`.
    $text = numberOrderPdfText('منى فقط 87,500.00');

    expect($text)->toContain('87,500.00 ﻂﻘﻓ ﻰﻨﻣ')
        ->and($text)->not->toContain('00.500,87');
});

it('leaves a grouped number untouched when it stands alone', function () {
    $text = numberOrderPdfText('87,500.00');

    expect($text)->toContain('87,500.00')
        ->and($text)->not->toContain('00.500,87');
});

it('keeps a number in logical order between two Arabic tokens', function () {
    $text = numberOrderPdfText('اشتراك 1,250.00 سنوي');

    expect($text)->toContain('يﻮﻨﺳ 1,250.00 كاﺮﺘﺷا')
        ->and($text)->not->toContain('00.250,1')
        ->and($text)->not->toContain('1.250,00');
});

it('keeps the cross-token order of a value a dash splits into two Arabic tokens', function () {
    // The two halves are separate Arabic runs inside one text node: they must still reverse as one.
    expect(numberOrderPdfText('رخصة إدارة — 1,250.00 — أساسية'))
        ->toContain('ﺔﻴﺳﺎﺳأ — 1,250.00 — ةرادإ ﺔﺼﺧر');

    expect(numberOrderPdfText('عرض سعر — تجديد الرخصة'))
        ->toContain('ﺔﺼﺧﺮﻟا ﺪﻳﺪﺠﺗ — ﺮﻌﺳ ضﺮﻋ');
});

it('keeps Western digits Western and the Arabic shaped', function () {
    $text = numberOrderPdfText('الفاتورة 12,345,678.90 ج.م.');

    expect($text)->toContain('12,345,678.90')
        ->and($text)->not->toContain('09.876,543,21')
        ->and($text)->not->toMatch('/[\x{0660}-\x{0669}]/u')
        ->and(preg_match_all('/[\x{FE70}-\x{FEFF}]/u', $text))->toBeGreaterThan(0);
});
