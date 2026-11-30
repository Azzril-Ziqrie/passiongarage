<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** GET /payment: halaman pembayaran sekarang ada di /checkout. Hanya meneruskan link lama (301). */
final readonly class PaymentController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $order = trim((string) $request->query('order', ''));

        return redirect()->to(url('checkout') . ($order !== '' ? '?order=' . urlencode($order) : ''), 301);
    }
}
