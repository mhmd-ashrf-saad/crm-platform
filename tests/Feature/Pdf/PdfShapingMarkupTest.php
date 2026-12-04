<?php

use Smalot\PdfParser\Parser;
use Webkul\Core\Traits\PDFHandler;

// Hostile on purpose: under the old `>([^<]+)<` walk a literal `>` inside an attribute ended the tag,
// so the rest of the tag and the attribute's Arabic were shaped.
function pdfMarkupShaped(string $html): string
{
    app()->setLocale('en');

    return (new class
    {
        use PDFHandler;

        public function shaped(string $html): string
        {
            return $this->adjustArabicAndPersianContent($html);
        }
    })->shaped($html);
}

function pdfMarkupTextLayer(string $html): string
{
    app()->setLocale('en');

    $renderer = new class
    {
        use PDFHandler;

        public function bytes(string $html): string
        {
            return $this->downloadPDF($html, 'pdf-markup')->getContent();
        }
    };

    return (new Parser)->parseContent($renderer->bytes($html))->getText();
}

function pdfMarkupDom(string $html): DOMDocument
{
    $document = new DOMDocument;

    // loadHTML() reads bytes as latin-1 unless the markup says otherwise.
    $document->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'), LIBXML_NOERROR | LIBXML_NOWARNING);

    return $document;
}

it('leaves an Arabic attribute value alone and shapes only the visible text', function () {
    // A literal `>` is legal inside an attribute value, and it is what ended the tag before.
    $html = "<html><body><div title=\"مهم > أساسي &amp; شريك\" data-note='خانة \"مزدوجة\"'>عرض سعر</div></body></html>";

    $shaped = pdfMarkupShaped($html);

    expect($shaped)->toContain('title="مهم > أساسي &amp; شريك"')
        ->and($shaped)->toContain('data-note=\'خانة "مزدوجة"\'')
        ->and($shaped)->not->toContain('ﻢﻬﻣ')
        ->and($shaped)->toContain('ﺮﻌﺳ ضﺮﻋ');

    $cell = pdfMarkupDom($shaped)->getElementsByTagName('div')->item(0);

    expect($cell->getAttribute('title'))->toBe('مهم > أساسي & شريك')
        ->and($cell->getAttribute('data-note'))->toBe('خانة "مزدوجة"')
        ->and(trim($cell->textContent))->toBe('ﺮﻌﺳ ضﺮﻋ');
});

it('leaves the contents of a style block alone', function () {
    $css = '/* عنوان عربي */ .wide > .narrow { content: "عربي"; }';

    $shaped = pdfMarkupShaped('<html><head><style>'.$css.'</style></head><body><p>منى</p></body></html>');

    expect($shaped)->toContain('<style>'.$css.'</style>')
        ->and($shaped)->toContain('ﻰﻨﻣ')
        ->and($shaped)->not->toContain('ﻲﺑﺮﻋ');
});

it('keeps a text value\'s escaped brackets, ampersand and quotes visible', function () {
    $shaped = pdfMarkupShaped('<html><body><p>مهم &gt; أساسي &lt; و &amp; &quot;اقتباس&quot;</p></body></html>');

    expect($shaped)->toContain('&quot;سﺎﺒﺘﻗا&quot; &amp; و &lt; ﻲﺳﺎﺳأ &gt; ﻢﻬﻣ');

    $paragraphs = pdfMarkupDom($shaped)->getElementsByTagName('p');

    expect($paragraphs->length)->toBe(1)
        ->and($paragraphs->item(0)->textContent)->toBe('"سﺎﺒﺘﻗا" & و < ﻲﺳﺎﺳأ > ﻢﻬﻣ');
});

it('fails loudly instead of shipping a document it could not walk', function () {
    expect(fn () => pdfMarkupShaped('<div title="خانة عربية><p>منى</p>'))->toThrow(RuntimeException::class)
        ->and(fn () => pdfMarkupShaped('<!-- منى سعيد'))->toThrow(RuntimeException::class);
});

it('renders a hostile document with its markup intact and its Arabic shaped', function () {
    $html = '<html><head><style>* { font-family: "DejaVu Sans"; }'
        .'.wide > .narrow { content: "عربي"; }</style></head>'
        .'<body><div title="مهم > أساسي">منى &amp; شركاء</div></body></html>';

    $text = pdfMarkupTextLayer($html);

    expect($text)->toContain('ءﺎﻛﺮﺷ & ﻰﻨﻣ')
        ->and($text)->not->toContain('amp;')
        ->and($text)->not->toContain('ﻢﻬﻣ');
});
