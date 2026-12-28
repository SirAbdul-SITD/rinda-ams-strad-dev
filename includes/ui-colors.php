<?php
/**
 * Works out a full set of interface colours from ONE colour (a school's own colour,
 * or the colour each portal starts with), so that text and buttons stay readable
 * whatever colour is chosen.
 *
 *   $c = ui_color_set('#0f766e');
 *   $c['light']['accent']      buttons (white text on it is always at least 4.5:1)
 *   $c['light']['accent-text'] links and icons on white
 *   $c['dark'][...]            the same names for dark mode
 *   $c['rail']                 the coloured menu strip
 *
 * The sums are done in OKLCH (even steps of lightness look even to the eye), and
 * the results are plain hex colours, which every browser understands.
 */

if (!function_exists('ui_color_set')) {

    function ui_color_valid($hex): bool
    {
        return is_string($hex) && preg_match('/^#[0-9a-f]{6}$/i', $hex) === 1;
    }

    /** '#rrggbb' to linear-light red, green, blue (0..1). */
    function ui_color_linear(string $hex): array
    {
        $out = [];
        foreach ([1, 3, 5] as $i) {
            $c = hexdec(substr($hex, $i, 2)) / 255;
            $out[] = $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }
        return $out;
    }

    /** WCAG contrast ratio between two colours (1 to 21). */
    function ui_color_contrast(string $a, string $b): float
    {
        $lum = static function (string $h): float {
            [$r, $g, $b] = ui_color_linear($h);
            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };
        $x = $lum($a);
        $y = $lum($b);
        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    /** '#rrggbb' to [lightness 0..1, chroma, hue in degrees]. */
    function ui_color_to_oklch(string $hex): array
    {
        [$r, $g, $b] = ui_color_linear($hex);
        $l = (0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b) ** (1 / 3);
        $m = (0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b) ** (1 / 3);
        $s = (0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b) ** (1 / 3);
        $A = 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s;
        $B = 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s;
        return [0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s, hypot($A, $B), fmod(rad2deg(atan2($B, $A)) + 360, 360)];
    }

    /** [lightness, chroma, hue] to '#rrggbb'; chroma is lowered until a screen can show it. */
    function ui_color_from_oklch(float $L, float $C, float $H): string
    {
        $L = max(0.0, min(1.0, $L));
        for ($c = max(0.0, $C); ; $c -= 0.002) {
            $c = max(0.0, $c);
            $a = $c * cos(deg2rad($H));
            $b = $c * sin(deg2rad($H));
            $l = ($L + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
            $m = ($L - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
            $s = ($L - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;
            $rgb = [
                4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
                -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
                -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
            ];
            if ($c === 0.0 || (min($rgb) >= -0.0005 && max($rgb) <= 1.0005)) {
                break;
            }
        }
        $hex = '#';
        foreach ($rgb as $v) {
            $v = max(0.0, min(1.0, $v));
            $v = $v <= 0.0031308 ? 12.92 * $v : 1.055 * $v ** (1 / 2.4) - 0.055;
            $hex .= sprintf('%02x', (int) round($v * 255));
        }
        return $hex;
    }

    /** Every accent colour the interface needs, for light and dark mode, from one seed colour. */
    function ui_color_set(string $seed): array
    {
        if (!ui_color_valid($seed)) {
            $seed = '#2456d3';
        }
        [$L, $C, $H] = ui_color_to_oklch($seed);
        $C = min($C, 0.21);
        $on = static function (float $l, float $c, float $step, string $against, float $need) use ($H): string {
            for ($i = 0; $i < 60; $i++, $l += $step) {
                $hex = ui_color_from_oklch($l, $c, $H);
                if (ui_color_contrast($hex, $against) >= $need) {
                    return $hex;
                }
            }
            return $hex;
        };
        // The chosen colour itself when white text is readable on it, else the nearest darker shade.
        $solid = ui_color_contrast($seed, '#ffffff') >= 4.6 && $L >= 0.30 ? strtolower($seed) : $on(min($L, 0.62), $C, -0.01, '#ffffff', 4.6);
        $sl = ui_color_to_oklch($solid)[0];
        $subtle = ui_color_from_oklch(0.965, min($C, 0.022), $H);
        $dSubtle = ui_color_from_oklch(0.270, min($C, 0.050), $H);
        $dSolid = ui_color_from_oklch(max(0.50, min(0.57, $sl + 0.06)), $C, $H);
        if (ui_color_contrast($dSolid, '#ffffff') < 4.5) {
            $dSolid = $on(0.57, $C, -0.01, '#ffffff', 4.5);
        }
        $dl = ui_color_to_oklch($dSolid)[0];
        return [
            'seed' => strtolower($seed),
            'light' => [
                'accent' => $solid,
                'accent-hover' => ui_color_from_oklch($sl - 0.05, $C, $H),
                'accent-press' => ui_color_from_oklch($sl - 0.09, $C * 0.95, $H),
                'accent-text' => $on(min($sl, 0.48), $C, -0.01, $subtle, 5.0),
                'accent-subtle' => $subtle,
                'accent-subtle-2' => ui_color_from_oklch(0.930, min($C, 0.045), $H),
                'accent-line' => ui_color_from_oklch(0.850, min($C, 0.075), $H),
                'tint' => ui_color_from_oklch(0.976, min($C, 0.006), $H),   // background of the side menu
            ],
            'dark' => [
                'accent' => $dSolid,
                'accent-hover' => ui_color_from_oklch($dl + 0.04, $C, $H),
                'accent-press' => ui_color_from_oklch($dl - 0.04, $C, $H),
                'accent-text' => $on(0.76, min($C, 0.125), 0.01, $dSubtle, 5.0),
                'accent-subtle' => $dSubtle,
                'accent-subtle-2' => ui_color_from_oklch(0.325, min($C, 0.070), $H),
                'accent-line' => ui_color_from_oklch(0.420, min($C, 0.090), $H),
                'tint' => ui_color_from_oklch(0.165, min($C, 0.008), $H),
            ],
            'rail' => ui_color_from_oklch(0.285, min($C, 0.105), $H),
            'rail-dark' => ui_color_from_oklch(0.215, min($C, 0.055), $H),
        ];
    }
}
