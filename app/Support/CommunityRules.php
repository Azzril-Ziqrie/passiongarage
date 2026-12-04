<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pengaturan section Community di beranda (kartu foto + nama + @username, di antara dua blok produk).
 * Disimpan sebagai satu baris JSON di admin_settings (key "home_community").
 * Fotonya item home_media dengan placement "community" (Caption = nama, Small text = @username).
 */
final readonly class CommunityRules
{
    public const KEY = 'home_community';

    public const DEFAULT_TITLE = 'you and passiongarage';

    public const TITLE_MAX = 80;

    /** Jumlah produk di atas section; sisanya tampil di bawah section. */
    public const DEFAULT_PRODUCTS_BEFORE = 8;

    public const PRODUCTS_BEFORE_MAX = 200;
}
