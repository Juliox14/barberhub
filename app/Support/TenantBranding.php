<?php

namespace App\Support;

use App\Models\Barbershop;

final class TenantBranding
{
    private const THEME_PALETTES = [
        'light' => [
            'surface' => '#F8F7F4',
            'text' => '#191814',
            'muted' => '#55534D',
            'subtle' => '#66635C',
            'border' => '#77746D',
        ],
        'dark' => [
            'surface' => '#151411',
            'text' => '#F7F3EB',
            'muted' => '#D0C9BD',
            'subtle' => '#C3BCAE',
            'border' => '#77736B',
        ],
    ];

    /**
     * @return array{primary: string, accent: string, primary_foreground: string, primary_text: string, accent_foreground: string, surface: string, text: string, muted: string, subtle: string, border: string, theme: string, description: string, booking_heading: string}
     */
    public static function resolve(Barbershop $barbershop): array
    {
        $primary = self::canonicalColor($barbershop->brand_primary_color, '#496C35');
        $accent = self::canonicalColor($barbershop->brand_accent_color, '#B8885A');
        $theme = in_array($barbershop->booking_theme, ['light', 'dark'], true)
            ? $barbershop->booking_theme
            : 'light';
        $palette = self::THEME_PALETTES[$theme];

        return [
            'primary' => $primary,
            'accent' => $accent,
            'primary_foreground' => self::readableForeground($primary),
            'primary_text' => self::primaryTextColor($primary, $palette),
            'accent_foreground' => self::readableForeground($accent),
            ...$palette,
            'theme' => $theme,
            'description' => (string) ($barbershop->brand_description ?? ''),
            'booking_heading' => (string) ($barbershop->booking_heading ?? 'Tu próxima cita, a tu manera.'),
        ];
    }

    public static function primaryColorPassesContrast(string $color, string $theme): bool
    {
        $palette = self::THEME_PALETTES[$theme] ?? self::THEME_PALETTES['light'];

        $tintedSurface = self::mixColors($color, $palette['surface'], 0.12);
        $primaryText = self::primaryTextColor($color, $palette);

        return self::contrastRatio(self::readableForeground($color), $color) >= 4.5
            && self::contrastRatio($primaryText, $palette['surface']) >= 4.5
            && self::contrastRatio($primaryText, $tintedSurface) >= 4.5;
    }

    /**
     * @param  array{surface: string, text: string, muted: string, subtle: string, border: string}  $palette
     */
    private static function primaryTextColor(string $primary, array $palette): string
    {
        $tintedSurface = self::mixColors($primary, $palette['surface'], 0.12);

        return self::contrastRatio($primary, $palette['surface']) >= 4.5
            && self::contrastRatio($primary, $tintedSurface) >= 4.5
                ? $primary
                : $palette['text'];
    }

    private static function mixColors(string $foreground, string $background, float $amount): string
    {
        $channels = [];
        foreach ([1, 3, 5] as $offset) {
            $front = hexdec(substr($foreground, $offset, 2));
            $back = hexdec(substr($background, $offset, 2));
            $channels[] = str_pad(dechex((int) round($front * $amount + $back * (1 - $amount))), 2, '0', STR_PAD_LEFT);
        }

        return '#'.strtoupper(implode('', $channels));
    }

    public static function readableForeground(string $background): string
    {
        $blackContrast = self::contrastRatio('#000000', $background);
        $whiteContrast = self::contrastRatio('#FFFFFF', $background);

        return $blackContrast >= $whiteContrast ? '#000000' : '#FFFFFF';
    }

    private static function canonicalColor(?string $color, string $fallback): string
    {
        return is_string($color) && preg_match('/\A#[0-9A-Fa-f]{6}\z/', $color) === 1
            ? strtoupper($color)
            : $fallback;
    }

    private static function contrastRatio(string $first, string $second): float
    {
        $firstLuminance = self::luminance($first);
        $secondLuminance = self::luminance($second);

        return (max($firstLuminance, $secondLuminance) + 0.05)
            / (min($firstLuminance, $secondLuminance) + 0.05);
    }

    private static function luminance(string $color): float
    {
        $channels = [
            hexdec(substr($color, 1, 2)) / 255,
            hexdec(substr($color, 3, 2)) / 255,
            hexdec(substr($color, 5, 2)) / 255,
        ];
        [$red, $green, $blue] = array_map(static fn (float $channel): float => $channel <= 0.04045
            ? $channel / 12.92
            : (($channel + 0.055) / 1.055) ** 2.4, $channels);

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }
}
