<?php

declare(strict_types=1);

namespace App\Support;

/** Aturan halaman link (/links), diatur dari admin (/admin/dashboard-links). Disimpan sebagai JSON di admin_settings. */
final readonly class LinkPageRules
{
    public const KEY = 'link_page';

    public const MAX_LINKS = 20;

    /** kunci => [label, CSS background, teks terang?] */
    public const PRESETS = [
        'paper' => ['Paper', '#f4f4f4', false],
        'ink' => ['Ink', '#111111', true],
        'chrome' => ['Chrome', 'linear-gradient(160deg,#f5f5f5,#b9bcc0 55%,#e9e9e9)', false],
        'asphalt' => ['Asphalt', 'linear-gradient(180deg,#3a3a3a,#0d0d0d)', true],
        'rust' => ['Rust', 'linear-gradient(170deg,#8a3b1e,#2b140c)', true],
        'moss' => ['Moss', 'linear-gradient(170deg,#33452f,#131b11)', true],
    ];

    public const BACKGROUNDS = ['preset', 'color', 'image', 'video'];

    /** Hanya http(s), mailto:, tel:, atau path di situs ini — bukan javascript: dan sejenisnya. */
    public static function isSafeUrl(string $url): bool
    {
        return preg_match('#^(https?://|mailto:|tel:|/(?!/))[^\s]+$#i', $url) === 1 || $url === '/';
    }

    /** Teks putih dipakai kalau warna latar gelap (kontras lebih tinggi daripada teks hitam). */
    public static function isDark(string $hex): bool
    {
        [$r, $g, $b] = array_map(static function (string $part): float {
            $c = hexdec($part) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b < 0.179;
    }
}
