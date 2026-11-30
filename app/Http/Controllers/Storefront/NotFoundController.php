<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Fallback untuk alamat yang tidak ada (dulu .htaccess aturan 5 + 404.php).
 * Alamat tanpa ekstensi (/asdasd) → beranda dengan pesan kecil (beranda membaca ?notfound=1).
 * 302 (bukan 301) supaya mesin pencari tidak menganggap beranda sebagai pengganti permanen.
 * Alamat berekstensi (/x.jpg) yang tidak ada → 404 biasa, seperti dulu.
 */
final readonly class NotFoundController
{
    public function __invoke(Request $request): RedirectResponse
    {
        if (preg_match('/\.[a-zA-Z0-9]+$/', $request->getPathInfo()) === 1) {
            abort(404);
        }

        return redirect()->to(rtrim(url('/'), '/') . '/?notfound=1', 302);
    }
}
