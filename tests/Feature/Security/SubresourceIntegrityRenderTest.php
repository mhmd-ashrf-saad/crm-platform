<?php

require_once dirname(__DIR__, 2).'/Support/blade-subresource-integrity.php';

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Webkul\Automation\Models\Webhook;

uses(DatabaseTransactions::class);

// The blade carrying the attribute proves nothing until the layout emits it.
// Each URL is matched to its own tag, so a hash pasted onto the wrong asset fails too.
function assertRenderedSri(string $route, array $hashes, array $parameters = []): void
{
    $response = test()->actingAs(getDefaultAdmin())->get(route($route, $parameters));

    $response->assertOk();

    $html = $response->getContent();

    expect(bladeSriViolations($html))->toBe([]);

    foreach ($hashes as $url => $hash) {
        expect($html)->toContain($url);

        preg_match('~<[^>]*'.preg_quote($url, '~').'[^>]*>~', $html, $tag);

        expect($tag)->not->toBeEmpty()
            ->and($tag[0])->toContain('integrity="'.$hash.'"')
            ->and($tag[0])->toContain('crossorigin="anonymous"');
    }
}

it('emits the chart funnel hash on the dashboard', function () {
    securityTestPipeline();

    assertRenderedSri('admin.dashboard.index', [
        'https://cdn.jsdelivr.net/npm/chartjs-chart-funnel@4.2.1/build/index.umd.min.js' => 'sha384-3s9Buv17hNMrULiw1fw1xLUac5oZZitue3rXD5XSWw8WACZcFJk1N79K4WeKwkDZ',
    ]);
});

it('emits every codemirror hash on the webhook create form', function () {
    assertRenderedSri('admin.settings.webhooks.create', [
        'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.30.0/codemirror.js' => 'sha384-hDVkc0yoFxTaExu/IngSbi+ypUS7emvIIw+XanqgRo8oSu1ey0CR6uAzV22fezg/',
        'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.30.0/mode/javascript/javascript.js' => 'sha384-S1JCkuNZec6d8+uXKJ+JdsXNBEZiozl0my2uuNcATHr+SVZJUqianMyjxhS+F2oS',
        'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.13.4/codemirror.css' => 'sha384-ayAY1F4W6brs1DOW3MU0j8FjIBc+thLUxbZVU2CXb4PnGnXfLw6zLVg4KzIAznNz',
        'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.63.3/theme/ayu-dark.min.css' => 'sha384-xWcgiCs8RKifYguldASXfXhT717Ys5Pi3bCjgToFTInA9uIjKSsT62Peojdnp3Oz',
    ]);
});

it('emits every codemirror hash on the webhook edit form', function () {
    $webhook = Webhook::create([
        'name' => 'SRI Probe Hook',
        'entity_type' => 'leads',
        'method' => 'post',
        'end_point' => 'https://example.invalid/hook',
        'payload_type' => 'default',
        'raw_payload_type' => 'default',
        'payload' => [],
        'headers' => [],
        'query_params' => [],
    ]);

    assertRenderedSri('admin.settings.webhooks.edit', [
        'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.30.0/codemirror.js' => 'sha384-hDVkc0yoFxTaExu/IngSbi+ypUS7emvIIw+XanqgRo8oSu1ey0CR6uAzV22fezg/',
        'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.30.0/mode/javascript/javascript.js' => 'sha384-S1JCkuNZec6d8+uXKJ+JdsXNBEZiozl0my2uuNcATHr+SVZJUqianMyjxhS+F2oS',
        'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.13.4/codemirror.css' => 'sha384-ayAY1F4W6brs1DOW3MU0j8FjIBc+thLUxbZVU2CXb4PnGnXfLw6zLVg4KzIAznNz',
        'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.63.3/theme/ayu-dark.min.css' => 'sha384-xWcgiCs8RKifYguldASXfXhT717Ys5Pi3bCjgToFTInA9uIjKSsT62Peojdnp3Oz',
    ], ['id' => $webhook->id]);
});
