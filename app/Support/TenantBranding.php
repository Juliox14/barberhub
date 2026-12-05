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
     * @return array{primary: string, accent: string, primary_foreground: string, accent_foreground: string, surface: string, text: string, muted: string, subtle: string, border: string, theme: string, description: string, booking_heading: string}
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

        return self::contrastRatio($color, $palette['surface']) >= 4.5;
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
