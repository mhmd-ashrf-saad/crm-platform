<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Smalot\PdfParser\Parser;
use Webkul\Admin\Http\Controllers\Lead\QuoteController as LeadQuoteController;
use Webkul\Contact\Models\Person;
use Webkul\Core\Traits\PDFHandler;
use Webkul\Product\Models\Product;
use Webkul\Quote\Models\Quote;
use Webkul\Quote\Models\QuoteItem;
use Webkul\User\Models\Role;
use Webkul\User\Models\User;

uses(DatabaseTransactions::class);

// Asserts on the produced PDF's text layer: markup assertions cannot see `amp;` printed on a page.
function quotePdfTextLayerActor(): User
{
    $role = Role::create([
        'name' => 'quote-pdf-text-'.uniqid(),
        'description' => 'test',
        'permission_type' => 'all',
    ]);

    return User::create([
        'name' => 'Quote PDF Text Actor',
        'email' => uniqid().'@example.com',
        'password' => bcrypt('password'),
        'status' => 1,
        'view_permission' => 'global',
        'role_id' => $role->id,
    ]);
}

function quotePdfTextLayerQuote(): Quote
{
    $user = quotePdfTextLayerActor();

    $person = Person::create([
        'name' => 'منى سعيد',
        'emails' => [['value' => uniqid().'@example.com', 'label' => 'work']],
        'user_id' => $user->id,
    ]);

    $quote = Quote::create([
        'subject' => 'سجلنا & شركاء',
        'description' => 'مهم > أساسي',
        'billing_address' => [
            'address' => '44 شارع جامعة الدول العربية، المهندسين',
            'postcode' => '12411',
            'city' => 'الجيزة',
            'state' => 'C',
            'country' => 'EG',
        ],
        'shipping_address' => [
            'address' => '44 شارع جامعة الدول العربية، المهندسين',
            'postcode' => '12411',
            'city' => 'الجيزة',
            'state' => 'C',
            'country' => 'EG',
        ],
        'sub_total' => 45000,
        'discount_amount' => 0,
        'tax_amount' => 6300,
        'adjustment_amount' => 0,
        'grand_total' => 51300,
        'expired_at' => now()->addDays(30),
        'user_id' => $user->id,
        'person_id' => $person->id,
    ]);

    $product = Product::create([
        'sku' => 'SLP-TXT-'.uniqid(),
        'name' => 'رخصة نظام إدارة العملاء',
        'price' => 45000,
        'quantity' => 1,
    ]);

    QuoteItem::create([
        'sku' => 'SLP-TXT-CORE',
        'name' => 'رخصة نظام إدارة العملاء',
        'quantity' => 1,
        'price' => 45000,
        'total' => 45000,
        'discount_amount' => 0,
        'tax_amount' => 6300,
        'product_id' => $product->id,
        'quote_id' => $quote->id,
    ]);

    return $quote->fresh();
}

function quotePdfTextLayer(string $bytes): string
{
    return (new Parser)->parseContent($bytes)->getText();
}

// Long product name, so the name column wraps: the order its lines extract in is the assertion.
function quotePdfWrappedQuote(): Quote
{
    $user = quotePdfTextLayerActor();

    $person = Person::create([
        'name' => 'منى سعيد',
        'emails' => [['value' => uniqid().'@example.com', 'label' => 'work']],
        'user_id' => $user->id,
    ]);

    $longName = 'رخصة نظام إدارة العملاء المتكامل لإدارة علاقات العملاء — أساسية للمؤسسات الكبيرة والصغيرة';

    $quote = Quote::create([
        'subject' => 'عرض سعر',
        'billing_address' => ['address' => 'الجيزة', 'postcode' => '12411', 'city' => 'الجيزة', 'state' => 'C', 'country' => 'EG'],
        'shipping_address' => ['address' => 'الجيزة', 'postcode' => '12411', 'city' => 'الجيزة', 'state' => 'C', 'country' => 'EG'],
        'sub_total' => 45000,
        'discount_amount' => 0,
        'tax_amount' => 6300,
        'adjustment_amount' => 0,
        'grand_total' => 51300,
        'expired_at' => now()->addDays(30),
        'user_id' => $user->id,
        'person_id' => $person->id,
    ]);

    $product = Product::create([
        'sku' => 'SLP-WRAP-'.uniqid(),
        'name' => $longName,
        'price' => 45000,
        'quantity' => 1,
    ]);

    QuoteItem::create([
        'sku' => 'SLP-WRAP-CORE',
        'name' => $longName,
        'quantity' => 1,
        'price' => 45000,
        'total' => 45000,
        'discount_amount' => 0,
        'tax_amount' => 6300,
        'product_id' => $product->id,
        'quote_id' => $quote->id,
    ]);

    return $quote->fresh();
}

// A long name with figures worth breaking: a zero discount token is too short to prove the column holds.
function quotePdfLongNameFigureQuote(): Quote
{
    $user = quotePdfTextLayerActor();

    $person = Person::create([
        'name' => 'منى سعيد',
        'emails' => [['value' => uniqid().'@example.com', 'label' => 'work']],
        'user_id' => $user->id,
    ]);

    $longName = 'رخصة نظام إدارة العملاء المتكامل لإدارة علاقات العملاء — أساسية للمؤسسات الكبيرة والصغيرة';

    $quote = Quote::create([
        'subject' => 'عرض سعر',
        'billing_address' => ['address' => 'الجيزة', 'postcode' => '12411', 'city' => 'الجيزة', 'state' => 'C', 'country' => 'EG'],
        'shipping_address' => ['address' => 'الجيزة', 'postcode' => '12411', 'city' => 'الجيزة', 'state' => 'C', 'country' => 'EG'],
        'sub_total' => 45000,
        'discount_amount' => 2500,
        'tax_amount' => 6300,
        'adjustment_amount' => 0,
        'grand_total' => 48800,
        'expired_at' => now()->addDays(30),
        'user_id' => $user->id,
        'person_id' => $person->id,
    ]);

    $product = Product::create([
        'sku' => 'SLP-FIG-'.uniqid(),
        'name' => $longName,
        'price' => 45000,
        'quantity' => 1,
    ]);

    QuoteItem::create([
        'sku' => 'SLP-FIG-CORE',
        'name' => $longName,
        'quantity' => 1,
        'price' => 45000,
        'total' => 45000,
        'discount_amount' => 2500,
        'tax_amount' => 6300,
        'product_id' => $product->id,
        'quote_id' => $quote->id,
    ]);

    return $quote->fresh();
}

// The bytes the emailed quote attaches, through the controller's own render path.
function quotePdfEmailedContent(Quote $quote): string
{
    $renderer = new ReflectionMethod(LeadQuoteController::class, 'renderQuotePdfContent');
    $renderer->setAccessible(true);

    return $renderer->invoke(app(LeadQuoteController::class), $quote);
}

it('prints an Arabic value containing an entity-escaped character instead of its entity', function () {
    $values = [
        'سجلنا & شركاء',
        'مهم > أساسي',
        'مهم < أساسي',
        'علامة " و \' اقتباس',
    ];

    $body = '';
    foreach ($values as $value) {
        $body .= '<p>'.htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8').'</p>';
    }

    $html = '<html><head><style>* { font-family: "DejaVu Sans"; }</style></head><body>'.$body.'</body></html>';

    $renderer = new class
    {
        use PDFHandler;

        public function shaped(string $html): string
        {
            return $this->adjustArabicAndPersianContent($html);
        }

        public function bytes(string $html): string
        {
            return $this->downloadPDF($html, 'quote-pdf-text-layer')->getContent();
        }
    };

    app()->setLocale('en');

    $text = quotePdfTextLayer($renderer->bytes($html));

    expect($text)->not->toContain('amp;')
        ->and($text)->not->toContain('gt;')
        ->and($text)->not->toContain('lt;')
        ->and($text)->not->toContain('quot;')
        ->and($text)->not->toContain('apos;')
        ->and($text)->not->toContain('039;');

    expect($text)->toContain('ءﺎﻛﺮﺷ & ﺎﻨﻠﺠﺳ')
        ->and($text)->toContain('ﻲﺳﺎﺳأ > ﻢﻬﻣ')
        ->and($text)->toContain('ﻲﺳﺎﺳأ < ﻢﻬﻣ')
        ->and($text)->toContain('سﺎﺒﺘﻗا \' و " ﺔﻣﻼﻋ');

    // Decoded for the shaper, re-escaped for the parser: `<` must not open a tag.
    $document = new DOMDocument;

    // loadHTML() reads bytes as latin-1 unless the markup says otherwise.
    $document->loadHTML(mb_convert_encoding($renderer->shaped($html), 'HTML-ENTITIES', 'UTF-8'), LIBXML_NOERROR | LIBXML_NOWARNING);

    $cells = [];

    foreach ($document->getElementsByTagName('p') as $cell) {
        $cells[] = $cell->textContent;
    }

    expect($cells)->toBe([
        'ءﺎﻛﺮﺷ & ﺎﻨﻠﺠﺳ',
        'ﻲﺳﺎﺳأ > ﻢﻬﻣ',
        'ﻲﺳﺎﺳأ < ﻢﻬﻣ',
        'سﺎﺒﺘﻗا \' و " ﺔﻣﻼﻋ',
    ]);
});

it('shapes the Arabic of a quote emailed as a PDF attachment', function () {
    app()->setLocale('en');

    $text = quotePdfTextLayer(quotePdfEmailedContent(quotePdfTextLayerQuote()));

    $presentationForms = preg_match_all('/[\x{FE70}-\x{FEFF}]/u', $text);

    expect($presentationForms)->toBeGreaterThan(0);

    // Where a base letter was, the text layer carries its presentation form.
    expect($text)->toContain('ﺪﻴﻌﺳ')
        ->and($text)->toContain('ﻰﻨﻣ')
        ->and($text)->toContain('ءﺎﻛﺮﺷ')
        ->and($text)->toContain('ﺎﻨﻠﺠﺳ')
        ->and($text)->toContain('ﺔﺼﺧر')
        ->and($text)->toContain('ﻲﺳﺎﺳأ');

    // The subject's `&` reaches the attachment as an ampersand, not as an entity.
    expect($text)->toContain('ءﺎﻛﺮﺷ & ﺎﻨﻠﺠﺳ')
        ->and($text)->not->toContain('amp;')
        ->and($text)->not->toContain('gt;');
});

it('reads a wrapped Arabic product name head-first in the English quote document', function () {
    app()->setLocale('en');

    $lines = explode("\n", quotePdfTextLayer(quotePdfEmailedContent(quotePdfWrappedQuote())));

    $headLine = null;
    $tailLine = null;

    foreach ($lines as $index => $line) {
        if ($headLine === null && str_contains($line, 'مﺎﻈﻧ ﺔﺼﺧر')) {
            $headLine = $index;
        }

        if ($tailLine === null && str_contains($line, 'ﺔﻴﺳﺎﺳأ') && $headLine !== null && $index > $headLine) {
            $tailLine = $index;
        }
    }

    // Before the switch the tail line extracted first (dompdf), so the name read backwards.
    expect($headLine)->not->toBeNull()
        ->and($tailLine)->not->toBeNull()
        ->and($tailLine)->toBeGreaterThan($headLine);
});

it('keeps discount and tax figures whole beside a twice-demo-length product name', function () {
    app()->setLocale('en');

    $bytes = quotePdfEmailedContent(quotePdfLongNameFigureQuote());

    $page = (new Parser)->parseContent($bytes)->getPages()[0];

    // Rendered-position probe: each figure token must sit in a single text chunk, at one position.
    $chunks = [];

    foreach ($page->getDataTm() as $item) {
        $chunks[] = trim((string) $item[1]);
    }

    foreach (['2,500.00', '6,300.00', '48,800.00', 'Quantity', 'Discount'] as $token) {
        expect(collect($chunks)->contains(fn ($chunk) => str_contains($chunk, $token)))->toBeTrue("{$token} extracted split across lines");
    }

    expect($page->getText())->toContain('2,500.00')
        ->and($page->getText())->toContain('6,300.00');
});
