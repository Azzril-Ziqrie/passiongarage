<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Varian warna per ukuran. (dulu includes/variants.php)
 *
 * Satu baris product_sizes = satu varian (ukuran + warna) dengan stok sendiri.
 * Karena keranjang, checkout, order, dan pengurangan stok semuanya memakai product_sizes.id,
 * warna ikut terbawa tanpa mengubah alur tersebut. Produk tanpa warna memakai color_name = ''.
 *
 * Kolom color_name/color_hex dan unique (product_id, size_id, color_name) dijamin migrasi, jadi
 * ddVariantColumnsReady()/ddAddVariantColumns()/ddUniqueIndexOn() tidak diperlukan lagi.
 */
final readonly class Variants
{
    private const HEX_PATTERN = '/^#[0-9a-f]{6}$/';

    /** Ekspresi SQL label varian, mis. "M / Black" (atau "M" kalau tanpa warna). Pakai di DB::raw / selectRaw. */
    public static function sizeLabelSql(string $size = 's', string $ps = 'ps'): string
    {
        return "CONCAT({$size}.name, IF({$ps}.color_name <> '', CONCAT(' / ', {$ps}.color_name), ''))";
    }

    /** Normalisasi nilai hex dari input admin ("#aabbcc" atau null). */
    public static function normalizeHex(?string $hex): ?string
    {
        $hex = strtolower(trim((string) $hex));

        return preg_match(self::HEX_PATTERN, $hex) ? $hex : null;
    }
}
