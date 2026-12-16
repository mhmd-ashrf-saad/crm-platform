<?php

declare(strict_types=1);

/**
 * The sales .docx deliverables must carry the approved Arabic terminology
 * (.agents/context/guides/arabic-terminology.md), the same vocabulary the
 * markdown sources in docs/sales/ were corrected onto. A .docx is a zip:
 * grepping the archive proves nothing because the text lives in
 * word/document.xml, so each case unzips the file and reads that part.
 *
 * The approved prospect stage name is deliberately not asserted absent:
 * «عميل محتمل» inside a stage chain («جديد ← متابعة ← عميل محتمل ← …»)
 * is the seeded stage name the glossary approves (§5.1), and every sheet
 * that lists the stages keeps it there.
 */
it('ships sales docx files whose document.xml carries no rejected rendering', function (string $file) {
    // Unit tests run without a booted Laravel application, so the project
    // root is resolved from this file instead of the base_path() helper.
    $path = dirname(__DIR__, 2)."/docs/sales/docx/{$file}";

    $this->assertFileExists($path, "missing sales deliverable: {$file}");

    $zip = new ZipArchive;
    $this->assertTrue($zip->open($path) === true, "{$file} is not a readable docx archive");

    try {
        $xml = $zip->getFromName('word/document.xml');
    } finally {
        $zip->close();
    }

    $this->assertNotFalse($xml, "{$file} has no word/document.xml");

    // Strip markup so a term split across runs still reads as the word a
    // reader sees; joining with a space keeps neighbouring runs apart.
    $text = preg_replace('/<[^>]+>/', ' ', $xml);

    // The documents rule: no word of the purged deal family survives.
    $this->assertSame(0, preg_match('/(?<![\p{Arabic}])[\p{Arabic}]*صفق[\p{Arabic}]*(?![\p{Arabic}])/u', $text), "{$file} still carries a purged deal-family word");

    foreach ([
        'مُنتصر',
        'منتصر',
        'قناة المبيعات',
        'قناة مبيعات',
        'لوحة القيادة',
        'المستودع',
        'المستودعات',
        'العملاء المحتملون',
        'مالك الصفقة',
        'مالك المبيعات',
        'نطاق رؤية',
    ] as $rejected) {
        $this->assertFalse(str_contains($text, $rejected), "{$file} still carries «{$rejected}»");
    }
})->with([
    'offer sheet' => ['offer-sheet-ar.docx'],
    'proposal' => ['proposal-ar.docx'],
    'sales playbook' => ['sales-playbook-ar.docx'],
    'scope of work' => ['scope-of-work-ar.docx'],
]);

it('keeps the approved opportunity vocabulary in every sales docx', function (string $file, string $term) {
    $zip = new ZipArchive;
    $zip->open(dirname(__DIR__, 2)."/docs/sales/docx/{$file}");
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();

    $text = preg_replace('/<[^>]+>/', ' ', $xml);

    $this->assertTrue(str_contains($text, $term), "{$file} no longer carries «{$term}»");
})->with([
    'offer sheet speaks of the opportunity' => ['offer-sheet-ar.docx', 'فرصة'],
    'proposal speaks of the opportunity' => ['proposal-ar.docx', 'فرصة'],
    'proposal names the sales pipeline' => ['proposal-ar.docx', 'مسار مبيعات'],
    'playbook names the won stage' => ['sales-playbook-ar.docx', 'مكتسب'],
    'scope names the sales pipeline' => ['scope-of-work-ar.docx', 'مسار المبيعات'],
]);
