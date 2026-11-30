<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Actions\Shop\BuildCartPage;
use App\Actions\Shop\StartCustomerSession;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** GET /cart (dulu cart.php): keranjang database pelanggan login; tamu dialihkan ke halaman login. */
final readonly class CartController
{
    public function __construct(
        private BuildCartPage $buildCartPage,
    ) {}

    public function __invoke(): View|RedirectResponse
    {
        $userId = session(StartCustomerSession::SESSION_KEY . '.id');
        if ($userId === null) {
            return redirect(url(ShopRedirects::LOGIN_PATH));
        }

        return view('shop.cart', $this->buildCartPage->handle((int) $userId) + [
            'message' => '',
            'error'   => '',
        ]);
    }
}
