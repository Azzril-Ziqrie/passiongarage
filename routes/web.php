<?php

declare(strict_types=1);

/*
| Rute dipecah per area. URL sama persis dengan versi PHP native (tanpa ekstensi .php).
*/

require __DIR__ . '/web/storefront.php';
require __DIR__ . '/web/shop.php';
require __DIR__ . '/web/checkout.php';
require __DIR__ . '/web/admin-catalog.php';
require __DIR__ . '/web/admin-content.php';
require __DIR__ . '/web/admin-orders.php';

/*
| Sajikan hasil upload dari UPLOADS_PATH (di luar public/). Web server menyajikan file di public/
| lebih dulu; rute ini hanya jalan kalau file tidak ada di sana.
*/
Route::get('/{path}', static function (string $path) {
    $file = uploadPath($path);
    abort_if(str_contains($path, '..') || ! is_file($file), 404);

    $mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'pdf' => 'application/pdf'][strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null;
    abort_if($mime === null, 404);

    return response()->file($file, ['Content-Type' => $mime, 'Cache-Control' => 'public, max-age=31536000', 'X-Content-Type-Options' => 'nosniff']);
})->where('path', '(assets/images/(products|hero|home|lookbook)|uploads/(blogs|payment-proofs|links))/[^/]+');
