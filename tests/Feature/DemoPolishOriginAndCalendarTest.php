<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Sijilna\Brand\Brand;

/**
 * Pin the two cosmetic defects of crm-kpu against the rendered interface:
 *
 *  - a browser page served from an origin that is not `APP_URL` must point
 *    its wordmark and favicon at the served origin, not at `APP_URL`; and
 *  - an activities-calendar event shorter than 30 minutes must carry a
 *    readable label outside its bar instead of an unlabelled strip.
 */
uses(DatabaseTransactions::class);

/**
 * Point every URL generator at an origin the test request does not come
 * from, the way the verification instance was served on port 8001 while
 * `APP_URL` still named port 8000.
 */
function demoPolishUseForeignAppUrl(): string
{
    $foreign = 'http://127.0.0.1:8000';

    config([
        'app.url' => $foreign,
        'filesystems.disks.public.url' => $foreign.'/storage',
    ]);

    URL::forceRootUrl($foreign);

    return $foreign;
}

it('renders brand asset paths without the configured origin', function () {
    $foreign = demoPolishUseForeignAppUrl();

    expect(Brand::assetUrlPath('sijilna-wordmark.svg'))
        ->toBe('/sijilna/asset/sijilna-wordmark.svg')
        ->not->toContain($foreign);

    expect(Brand::storedUrlPath(Brand::PUBLISHED_LOGO_PATH))
        ->toBe('/storage/'.Brand::PUBLISHED_LOGO_PATH)
        ->not->toContain($foreign)
        ->not->toContain('://');

    /**
     * The stored path still names the file the public disk holds, so the
     * browser resolves it to a real asset on the served origin.
     */
    expect(Storage::disk('public')->exists(Brand::PUBLISHED_LOGO_PATH))->toBeTrue();

    /**
     * And the served-asset path answers on this origin.
     */
    test()->get(Brand::assetUrlPath('sijilna-wordmark.svg'))->assertOk();
});

it('renders the login wordmark and favicon against the served origin', function () {
    $foreign = demoPolishUseForeignAppUrl();

    $body = (string) test()->get(route('admin.session.create'))->assertOk()->getContent();

    /**
     * The wordmark `<img>` carries a path-only source: no foreign absolute
     * prefix, and the path itself is the published logo (or the served
     * fallback when nothing is configured).
     */
    expect($body)->not->toContain($foreign.'/storage/')
        ->not->toContain($foreign.'/sijilna/asset/');

    /**
     * The login logo carries no `id` (the session blades are outside the
     * header toggle's surface), so find it by its brand path instead: the
     * published raster under `/storage/`, or the served wordmark.
     */
    preg_match_all('/<img[^>]*src="([^"]+)"/s', $body, $imgMatches);

    $logoSrcs = array_values(array_filter(
        $imgMatches[1],
        fn (string $src) => str_contains($src, 'sijilna')
    ));

    expect($logoSrcs)->not->toBeEmpty('the login page renders no brand logo image');

    $logoSrc = $logoSrcs[0];

    expect($logoSrc)->toStartWith('/')
        ->not->toContain('://');

    if (core()->getConfigData('general.general.admin_logo.logo_image')) {
        expect($logoSrc)->toBe('/storage/'.core()->getConfigData('general.general.admin_logo.logo_image'));
    }

    /**
     * The favicon link is path-only too.
     */
    preg_match('/<link[^>]*rel="shortcut icon"[^>]*>/s', $body, $linkMatch);
    preg_match('/href="([^"]+)"/', $linkMatch[0] ?? '', $hrefMatch);

    expect($hrefMatch[1] ?? null)->not->toBeNull('the login page renders no favicon link')
        ->and($hrefMatch[1])->toStartWith('/')
        ->not->toContain('://')
        ->not->toContain($foreign);
});

it('renders no unused logo preload on an authenticated admin page', function () {
    $foreign = demoPolishUseForeignAppUrl();

    $body = (string) test()->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.dashboard.index'))
        ->assertOk()
        ->getContent();

    /**
     * The preload pointed at a `cache/logo/sijilna.png` that does not exist
     * on disk (crm-kpu), so the browser warned about it on every page. It is
     * gone rather than repointed: a page whose logo comes from config cannot
     * preload one fixed file honestly in both branches.
     */
    expect($body)->not->toContain('cache/logo/sijilna.png')
        ->not->toContain('rel="preload" as="image"')
        ->not->toContain("rel='preload' as='image'")
        ->not->toContain($foreign.'/storage/')
        ->not->toContain($foreign.'/sijilna/asset/');
});

it('labels sub-30-minute calendar events outside their bar', function () {
    $body = (string) test()->actingAs(getDefaultAdmin(), 'user')
        ->get(route('admin.activities.index', ['view-type' => 'calendar']))
        ->assertOk()
        ->getContent();

    /**
     * The segment classifier flags only events under 30 minutes, the
     * template renders an outside label for exactly those, and the inside
     * label is suppressed for them so the bar and its label never duplicate
     * a clipped copy. Longer events keep the previous inside label.
     */
    expect($body)->toContain('data-sijilna-island="activity-calendar"');

    $island = (string) file_get_contents(base_path('packages/Sijilna/Ui/resources/js/components/ActivityCalendar.vue'));

    expect($island)->toContain('_isShort:')
        ->toContain('30 * 60 * 1000')
        ->toContain('vuecal__event-label')
        ->toContain('v-if="event._isShort"')
        ->toContain('v-if="! event._isShort"');

    /**
     * The outside label always shows the full time range, including on a
     * phone-width column where the inside label only shows the start.
     */
    expect($island)->toContain('{{ formatTime(event.start) }} – {{ formatTime(event.end) }}');
});
