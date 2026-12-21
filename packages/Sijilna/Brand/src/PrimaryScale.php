<?php

namespace Sijilna\Brand;

final class PrimaryScale
{
    /** Recorded Direction A OKLCH lightness targets (docs/design/rebrand-palette-directions.md section 10). */
    public const LIGHTNESS = [
        50 => 0.9740,
        100 => 0.9360,
        200 => 0.8880,
        300 => 0.8180,
        400 => 0.7240,
        500 => 0.6300,
        600 => 0.5480,
        700 => 0.4740,
        800 => 0.4080,
        900 => 0.3430,
        950 => 0.2660,
    ];

    public const CHROMA = [
        50 => 0.0100,
        100 => 0.0180,
        200 => 0.0300,
        300 => 0.0450,
        400 => 0.0580,
        500 => 0.0680,
        600 => 0.0740,
        700 => 0.0770,
        800 => 0.0775,
        900 => 0.07622,
        950 => 0.0680,
    ];

    public const ANCHOR_STEP = 900;

    /** @var array<int, string> */
    public const LIGHT_ALIAS_STEPS = [
        'action-hover' => 800,
        'action-secondary-text' => 900,
        'action-secondary-border' => 900,
        'link' => 700,
        'link-hover' => 900,
        'focus-ring' => 700,
        'row-hover' => 50,
        'row-selected' => 100,
        'header-border' => 950,
        'tag-text-cyan' => 700,
        'tag-bg-cyan' => 100,
        'tag-text-turquoise' => 700,
        'tag-bg-turquoise' => 100,
        'tag-text-sky' => 700,
        'tag-bg-sky' => 100,
        'tag-text-blue' => 700,
        'tag-bg-blue' => 100,
    ];

    /** @var array<int, string> */
    public const DARK_ALIAS_STEPS = [
        'action-bg' => 800,
        'action-hover' => 700,
        'action-secondary-text' => 200,
        'action-secondary-border' => 400,
        'link' => 300,
        'link-hover' => 200,
        'focus-ring' => 300,
        'row-hover' => 950,
        'row-selected' => 900,
        'header-bar' => 950,
        'tag-text-cyan' => 300,
        'tag-bg-cyan' => 900,
        'tag-text-turquoise' => 300,
        'tag-bg-turquoise' => 900,
        'tag-text-sky' => 300,
        'tag-bg-sky' => 900,
        'tag-text-blue' => 300,
        'tag-bg-blue' => 900,
    ];

    /**
     * Twenty's accent tokens (resources/assets/css/twenty-tokens.css) mapped onto the same
     * OKLCH ramp, light mode: accent1 lightest to accent12 darkest. accent9 is the primary
     * action and carries the anchor, accent10 the action hover and accent11 the link role,
     * the same steps the old alias map used (blueprint §G.4).
     *
     * @var array<string, int>
     */
    public const ACCENT_LIGHT_STEPS = [
        'accent1' => 50,
        'accent2' => 100,
        'accent3' => 200,
        'accent4' => 300,
        'accent5' => 400,
        'accent6' => 500,
        'accent7' => 600,
        'accent8' => 700,
        'accent9' => 900,
        'accent10' => 800,
        'accent11' => 700,
        'accent12' => 950,
    ];

    /**
     * Dark mode: Twenty reverses the ramp (accent1 darkest to accent12 lightest) while
     * accent9 stays the anchor, so the primary action reads the same brand colour in both modes.
     *
     * @var array<string, int>
     */
    public const ACCENT_DARK_STEPS = [
        'accent1' => 950,
        'accent2' => 900,
        'accent3' => 800,
        'accent4' => 700,
        'accent5' => 600,
        'accent6' => 500,
        'accent7' => 400,
        'accent8' => 300,
        'accent9' => 900,
        'accent10' => 800,
        'accent11' => 300,
        'accent12' => 200,
    ];

    /** @return array{valid: bool, anchor: ?string, steps: array<int, string>, css: ?string, accent_css: ?string, warnings: list<string>} */
    public static function resolve(string $anchor): array
    {
        $normalized = Brand::normalizeHexColor($anchor);

        if ($normalized === null) {
            return self::invalid(null, 'primary_color is not a #RGB or #RRGGBB colour; keeping the house palette.');
        }

        if (Brand::contrastRatio($normalized, Brand::PAPER_COLOR) < Brand::MIN_BRAND_CONTRAST) {
            return self::invalid($normalized, 'primary_color contrast against the paper surface is below '.Brand::MIN_BRAND_CONTRAST.'; keeping the house palette.');
        }

        $steps = self::deriveSteps($normalized);
        $failures = self::contrastFailures($steps);

        if ($failures !== []) {
            return [
                'valid' => false,
                'anchor' => $normalized,
                'steps' => [],
                'css' => null,
                'accent_css' => null,
                'warnings' => $failures,
            ];
        }

        return [
            'valid' => true,
            'anchor' => $normalized,
            'steps' => $steps,
            'css' => self::stylesheet($normalized, $steps),
            'accent_css' => self::accentStylesheet($normalized, $steps),
            'warnings' => [],
        ];
    }

    /** @return array{valid: false, anchor: ?string, steps: array<int, string>, css: null, accent_css: null, warnings: list<string>} */
    protected static function invalid(?string $anchor, string $warning): array
    {
        return [
            'valid' => false,
            'anchor' => $anchor,
            'steps' => [],
            'css' => null,
            'accent_css' => null,
            'warnings' => [$warning],
        ];
    }

    /** @return array<int, string> */
    public static function deriveSteps(string $anchor): array
    {
        [$anchorL, $anchorC, $anchorH] = self::hexToOklch($anchor);
        $lightScale = $anchorL < self::LIGHTNESS[50]
            ? (self::LIGHTNESS[50] - $anchorL) / (self::LIGHTNESS[50] - self::LIGHTNESS[self::ANCHOR_STEP])
            : 0.0;
        $anchorStep = self::ANCHOR_STEP;
        $baseL = self::LIGHTNESS[$anchorStep];
        $baseC = self::CHROMA[$anchorStep];
        $steps = [];

        foreach (self::LIGHTNESS as $step => $targetL) {
            if ($step === $anchorStep) {
                $steps[$step] = $anchor;

                continue;
            }

            $offset = $targetL - $baseL;
            $lightness = $step < $anchorStep
                ? $anchorL + $offset * $lightScale
                : max(0.03, $anchorL + $offset);
            $chroma = $anchorC * (self::CHROMA[$step] / $baseC);

            $steps[$step] = self::oklchToHex($lightness, $chroma, $anchorH);
        }

        return $steps;
    }

    protected static function contrastFailures(array $steps): array
    {
        $paper = Brand::PAPER_COLOR;
        $white = '#FFFFFF';
        $darkCanvas = '#031526';
        $darkCard = '#12263A';
        $ink = '#12263A';

        $pairs = [
            ['primary-900 on paper', $steps[900], $paper, 4.5],
            ['primary-900 on white', $steps[900], $white, 4.5],
            ['primary-800 (action hover) on paper', $steps[800], $paper, 4.5],
            ['primary-700 (link) on paper', $steps[700], $paper, 4.5],
            ['primary-700 (link) on white', $steps[700], $white, 4.5],
            ['primary-700 link on primary-100 chip', $steps[700], $steps[100], 4.5],
            ['body ink on primary-50 row hover', $ink, $steps[50], 4.5],
            ['body ink on primary-100 row selected', $ink, $steps[100], 4.5],
            ['primary-300 dark link on dark canvas', $steps[300], $darkCanvas, 4.5],
            ['primary-200 dark link hover on dark canvas', $steps[200], $darkCanvas, 4.5],
            ['primary-200 dark secondary text on dark card', $steps[200], $darkCard, 4.5],
            ['primary-800 dark action on paper', $steps[800], $paper, 4.5],
            ['primary-700 dark action hover on paper', $steps[700], $paper, 4.5],
            ['primary-300 dark tag text on primary-900', $steps[300], $steps[900], 4.5],
            ['primary-950 dark header bar on paper', $steps[950], $paper, 4.5],
            ['primary-400 dark secondary border on dark card', $steps[400], $darkCard, 3.0],
        ];

        $failures = [];

        foreach ($pairs as [$label, $foreground, $background, $minimum]) {
            $ratio = Brand::contrastRatio($foreground, $background);

            if ($ratio < $minimum) {
                $failures[] = sprintf(
                    'primary_color derivation refused: %s measures %.2f:1, below %.1f:1; keeping the house palette.',
                    $label,
                    $ratio,
                    $minimum,
                );
            }
        }

        return $failures;
    }

    /** @param  array<int, string>  $steps */
    public static function stylesheet(string $anchor, array $steps): string
    {
        $lines = [
            '/* Per-client palette override - derived in OKLCH from '.$anchor.'; appended after the shipped Direction A tokens. */',
            ':root {',
        ];

        foreach ($steps as $step => $hex) {
            $lines[] = sprintf('    --sijilna-primary-%d-rgb: %s; /* %s */', $step, self::channels($hex), $hex);
        }

        $lines[] = '    --sijilna-action-bg: '.$anchor.';';
        $lines[] = '    --sijilna-header-bar: '.$anchor.';';

        foreach (self::LIGHT_ALIAS_STEPS as $alias => $step) {
            $lines[] = sprintf('    --sijilna-%s: %s;', $alias, $steps[$step]);
        }

        $lines[] = '}';
        $lines[] = '.dark {';

        foreach (self::DARK_ALIAS_STEPS as $alias => $step) {
            $lines[] = sprintf('    --sijilna-%s: %s;', $alias, $steps[$step]);
        }

        $lines[] = '    --sijilna-header-border: #445162;';
        $lines[] = '}';

        return implode("\n", $lines)."\n";
    }

    /**
     * The Twenty accent family for a per-client palette (blueprint §G.4). Emitted as its
     * own stylesheet appended after ui.css, so the shipped Twenty values stay the default
     * and the neutral ramps and tag tones are never touched.
     *
     * @param  array<int, string>  $steps
     */
    public static function accentStylesheet(string $anchor, array $steps): string
    {
        $lines = [
            '/* Per-client accent override - derived in OKLCH from '.$anchor.'; appended after the Twenty token stylesheet and ui.css (blueprint §G.4). */',
            ':root, .light {',
        ];

        foreach (self::ACCENT_LIGHT_STEPS as $token => $step) {
            $lines[] = sprintf('    --t-accent-%s: %s;', $token, $steps[$step]);
        }

        $lines[] = sprintf('    --t-accent-primary: %s;', $steps[self::ACCENT_LIGHT_STEPS['accent5']]);
        $lines[] = sprintf('    --t-accent-secondary: %s;', $steps[self::ACCENT_LIGHT_STEPS['accent5']]);
        $lines[] = sprintf('    --t-accent-tertiary: %s;', $steps[self::ACCENT_LIGHT_STEPS['accent3']]);
        $lines[] = sprintf('    --t-accent-quaternary: %s;', $steps[self::ACCENT_LIGHT_STEPS['accent2']]);
        $lines[] = sprintf('    --t-accent-accent3570: %s;', $steps[self::ACCENT_LIGHT_STEPS['accent8']]);
        $lines[] = sprintf('    --t-accent-accent4060: %s;', $steps[self::ACCENT_LIGHT_STEPS['accent8']]);
        $lines[] = sprintf('    --t-accent-transparent: rgba(%s, 0.07);', str_replace(' ', ', ', self::channels($anchor)));
        $lines[] = '}';
        $lines[] = '.dark {';

        foreach (self::ACCENT_DARK_STEPS as $token => $step) {
            $lines[] = sprintf('    --t-accent-%s: %s;', $token, $steps[$step]);
        }

        $lines[] = sprintf('    --t-accent-primary: %s;', $steps[self::ACCENT_DARK_STEPS['accent5']]);
        $lines[] = sprintf('    --t-accent-secondary: %s;', $steps[self::ACCENT_DARK_STEPS['accent5']]);
        $lines[] = sprintf('    --t-accent-tertiary: %s;', $steps[self::ACCENT_DARK_STEPS['accent3']]);
        $lines[] = sprintf('    --t-accent-quaternary: %s;', $steps[self::ACCENT_DARK_STEPS['accent2']]);
        $lines[] = sprintf('    --t-accent-accent3570: %s;', $steps[self::ACCENT_DARK_STEPS['accent8']]);
        $lines[] = sprintf('    --t-accent-accent4060: %s;', $steps[self::ACCENT_DARK_STEPS['accent8']]);
        $lines[] = sprintf('    --t-accent-transparent: rgba(%s, 0.34);', str_replace(' ', ', ', self::channels($anchor)));
        $lines[] = '}';

        return implode("\n", $lines)."\n";
    }

    public static function channels(string $hex): string
    {
        return sprintf(
            '%d %d %d',
            hexdec(substr($hex, 1, 2)),
            hexdec(substr($hex, 3, 2)),
            hexdec(substr($hex, 5, 2)),
        );
    }

    /** @return array{0: float, 1: float, 2: float} */
    public static function hexToOklch(string $hex): array
    {
        $rgb = [
            hexdec(substr($hex, 1, 2)) / 255,
            hexdec(substr($hex, 3, 2)) / 255,
            hexdec(substr($hex, 5, 2)) / 255,
        ];

        foreach ($rgb as $i => $channel) {
            $rgb[$i] = $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }

        [$r, $g, $b] = $rgb;

        $l = 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b;
        $m = 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b;
        $s = 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b;

        $l_ = $l ** (1 / 3);
        $m_ = $m ** (1 / 3);
        $s_ = $s ** (1 / 3);

        $lightness = 0.2104542553 * $l_ + 0.7936177850 * $m_ - 0.0040720468 * $s_;
        $a = 1.9779984951 * $l_ - 2.4285922050 * $m_ + 0.4505937099 * $s_;
        $bValue = 0.0259040371 * $l_ + 0.7827717662 * $m_ - 0.8086757660 * $s_;

        $hue = fmod(rad2deg(atan2($bValue, $a)) + 360, 360);

        return [$lightness, sqrt($a ** 2 + $bValue ** 2), $hue];
    }

    public static function oklchToHex(float $lightness, float $chroma, float $hue): string
    {
        $inGamut = function (float $candidateChroma) use ($lightness, $hue): bool {
            foreach (self::oklchToLinearRgb($lightness, $candidateChroma, $hue) as $channel) {
                if ($channel < -0.000001 || $channel > 1.000001) {
                    return false;
                }
            }

            return true;
        };

        if (! $inGamut($chroma)) {
            $low = 0.0;
            $high = $chroma;

            for ($i = 0; $i < 40; $i++) {
                $mid = ($low + $high) / 2;

                if ($inGamut($mid)) {
                    $low = $mid;
                } else {
                    $high = $mid;
                }
            }

            $chroma = $low;
        }

        $encoded = [];

        foreach (self::oklchToLinearRgb($lightness, $chroma, $hue) as $channel) {
            $channel = min(1.0, max(0.0, $channel));
            $srgb = $channel <= 0.0031308 ? 12.92 * $channel : 1.055 * ($channel ** (1 / 2.4)) - 0.055;
            $encoded[] = (int) round(min(1.0, max(0.0, $srgb)) * 255);
        }

        return sprintf('#%02X%02X%02X', $encoded[0], $encoded[1], $encoded[2]);
    }

    /** @return array{0: float, 1: float, 2: float} */
    protected static function oklchToLinearRgb(float $lightness, float $chroma, float $hue): array
    {
        $a = $chroma * cos(deg2rad($hue));
        $b = $chroma * sin(deg2rad($hue));

        $l_ = $lightness + 0.3963377774 * $a + 0.2158037573 * $b;
        $m_ = $lightness - 0.1055613458 * $a - 0.0638541728 * $b;
        $s_ = $lightness - 0.0894841775 * $a - 1.2914855480 * $b;

        $l = $l_ ** 3;
        $m = $m_ ** 3;
        $s = $s_ ** 3;

        return [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ];
    }
}
