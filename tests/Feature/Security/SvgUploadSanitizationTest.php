<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Webkul\Core\Traits\Sanitizer;

// The sanitizer must decide by content, not by the client-supplied name: TinyMCE derives the stored
// extension from the file's own bytes, so `payload.png` holding SVG markup is served as an SVG.
const MALICIOUS_SVG = <<<'SVG'
<?xml version="1.0"?>
<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100">
  <script>alert(document.domain)</script>
  <a xlink:href="javascript:alert(1)"><text x="0" y="20">click</text></a>
  <rect width="100" height="100" onload="alert(1)" />
</svg>
SVG;

// CVE-2026-107380: `&Tab;` is `#` in XML but a TAB in HTML5, so the browser follows the javascript: URL.
const DTD_NAMED_REFERENCE_SVG = <<<'SVG'
<?xml version="1.0"?>
<!DOCTYPE svg [
  <!ENTITY Tab "#">
]>
<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10">
  <a href="&Tab;javascript:alert(document.domain)"><text x="0" y="5">click</text></a>
</svg>
SVG;

// CVE-2026-107381: xlink:HrEf skipped the <use> nesting limit and was then normalised back to live.
const USE_NESTING_BOMB_SVG = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="10" height="10">
  <g id="level1"><use xlink:HrEf="#level2"/></g>
  <g id="level2"><use xlink:HrEf="#level3"/></g>
  <g id="level3"><use xlink:HrEf="#level4"/></g>
  <g id="level4"><use xlink:HrEf="#level5"/></g>
  <g id="level5"><use xlink:HrEf="#level6"/></g>
  <g id="level6"><use xlink:HrEf="#level1"/></g>
  <use xlink:HrEf="#level1"/>
</svg>
SVG;

// CVE-2026-107379: on 0.22.0 this payload aborts PHP (`free(): invalid pointer`) rather than failing.
const DTD_ATTRIBUTE_DEFAULT_SVG = <<<'SVG'
<?xml version="1.0"?>
<!DOCTYPE svg [
  <!ATTLIST svg badhref CDATA #FIXED "javascript:alert(1)">
]>
<svg xmlns="http://www.w3.org/2000/svg" badhref="javascript:alert(1)" width="10" height="10">
  <rect width="1" height="1"/>
</svg>
SVG;

const BENIGN_SVG = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="120" height="40" viewBox="0 0 120 40">
  <g fill="#0a7d55"><rect x="2" y="2" width="116" height="36" rx="4"/></g>
  <path d="M10 20 L30 30 L50 10" stroke="#ffffff" stroke-width="2" fill="none"/>
  <text x="60" y="25" font-family="Arial" font-size="12" fill="#fff">Sijilna &amp; Co</text>
  <a href="/admin/login"><text x="5" y="35" font-size="8">sign in</text></a>
</svg>
SVG;

function svgSanitizer(): object
{
    return new class
    {
        use Sanitizer;
    };
}

beforeEach(function () {
    Storage::fake();
});

// A rejected upload reads back as an empty string, so each assertion sees what a visitor is served.
function storeThenSanitize(string $storedPath, string $clientName, string $contents = MALICIOUS_SVG): string
{
    Storage::put($storedPath, $contents);

    svgSanitizer()->sanitizeSvg(
        $storedPath,
        UploadedFile::fake()->createWithContent($clientName, $contents)
    );

    return (string) Storage::get($storedPath);
}

it('sanitizes an svg uploaded under a non-svg name', function () {
    $result = storeThenSanitize('tinymce/abc123.svg', 'payload.png');

    expect($result)->not->toContain('<script')
        ->and($result)->not->toContain('onload')
        ->and($result)->not->toContain('javascript:');
});

it('still sanitizes an svg named honestly', function () {
    $result = storeThenSanitize('tinymce/abc123.svg', 'logo.svg');

    expect($result)->not->toContain('<script')
        ->and($result)->not->toContain('onload');
});

it('sanitizes svg markup even when neither the name nor the stored path says svg', function () {
    $result = storeThenSanitize('configuration/abc123.png', 'payload.png');

    expect($result)->not->toContain('<script')
        ->and($result)->not->toContain('onload');
});

it('detects svg by stored path and by markup, not only by client name', function () {
    $sanitizer = svgSanitizer();

    expect($sanitizer->isSvgPath('tinymce/abc.svg'))->toBeTrue()
        ->and($sanitizer->isSvgPath('tinymce/abc.png'))->toBeFalse()
        ->and($sanitizer->hasSvgMarkup(MALICIOUS_SVG))->toBeTrue()
        ->and($sanitizer->hasSvgMarkup('just plain text'))->toBeFalse();
});

it('leaves a genuine non-svg upload untouched', function () {
    $png = "\x89PNG\r\n\x1a\n".str_repeat("\x00", 32);

    Storage::put('tinymce/real.png', $png);

    svgSanitizer()->sanitizeSvg(
        'tinymce/real.png',
        UploadedFile::fake()->createWithContent('real.png', $png)
    );

    expect(Storage::get('tinymce/real.png'))->toBe($png);
});

it('refuses an svg that smuggles javascript: through a dtd entity / named-character-reference collision', function () {
    $result = storeThenSanitize('tinymce/dtd.svg', 'logo.svg', DTD_NAMED_REFERENCE_SVG);

    expect($result)->not->toContain('javascript:')
        ->and($result)->not->toContain('&Tab;')
        ->and($result)->not->toContain('<!DOCTYPE')
        ->and($result)->not->toContain('<!ENTITY');
});

it('removes every use element from a nesting bomb spelled with mixed-case xlink:HrEf', function () {
    $result = storeThenSanitize('tinymce/bomb.svg', 'logo.svg', USE_NESTING_BOMB_SVG);

    expect(substr_count(strtolower($result), '<use'))->toBe(0)
        ->and($result)->not->toContain('xlink:href');
});

it('survives a dtd attribute default without storing the declared attribute', function () {
    $result = storeThenSanitize('tinymce/dtd-attr.svg', 'logo.svg', DTD_ATTRIBUTE_DEFAULT_SVG);

    expect($result)->not->toContain('badhref')
        ->and($result)->not->toContain('javascript:')
        ->and($result)->not->toContain('<!ATTLIST');
});

it('keeps a benign svg intact', function () {
    $result = storeThenSanitize('tinymce/logo.svg', 'logo.svg', BENIGN_SVG);

    expect($result)->toContain('<rect')
        ->and($result)->toContain('fill="#0a7d55"')
        ->and($result)->toContain('<path')
        ->and($result)->toContain('stroke="#ffffff"')
        ->and($result)->toContain('Sijilna &amp; Co')
        ->and($result)->toContain('href="/admin/login"')
        ->and($result)->not->toContain('<script')
        ->and($result)->not->toContain('onload');

    $document = new DOMDocument;

    expect($document->loadXML($result))->toBeTrue();
});
