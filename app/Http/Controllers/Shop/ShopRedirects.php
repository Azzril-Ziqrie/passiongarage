<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

/**
 * Tujuan redirect area Shop.
 * Versi lama mengarah ke login.php yang tidak pernah ada di repo (berakhir di 404 → beranda ?notfound=1);
 * dipertahankan sebagai /login supaya perilakunya sama dan otomatis benar bila halaman login dibuat nanti.
 */
final class ShopRedirects
{
    public const LOGIN_PATH = 'login';
    public const HOME_PATH = '/';
}
