<?php

declare(strict_types=1);

namespace App\Support;

use Locale;

/** Tampilan negara untuk panel analytics. (dulu analyticsCountryName() & analyticsFlag()) */
final readonly class CountryDisplay
{
    private const REGIONAL_INDICATOR_A = 0x1F1E6;

    /** Nama negara bahasa Inggris dari kode ISO-2 ('' → "Unknown"). */
    public static function name(string $code): string
    {
        if ($code === '') {
            return 'Unknown';
        }
        $name = class_exists(Locale::class) ? (string) Locale::getDisplayRegion('-'.$code, 'en') : '';

        return $name !== '' && $name !== $code ? $name : $code;
    }

    /** Emoji bendera dari kode ISO-2. */
    public static function flag(string $code): string
    {
        if (preg_match('/^[A-Z]{2}$/', $code) !== 1) {
            return '';
        }

        return mb_chr(self::REGIONAL_INDICATOR_A + ord($code[0]) - 65).mb_chr(self::REGIONAL_INDICATOR_A + ord($code[1]) - 65);
    }
}
