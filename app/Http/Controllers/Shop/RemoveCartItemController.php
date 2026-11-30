<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Actions\Shop\BuildCartPage;
use App\Actions\Shop\RemoveCartItem;
use App\Actions\Shop\StartCustomerSession;
use App\Http\Requests\Shop\RemoveCartItemRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * POST /cart (form "Remove"): hapus item lalu tampilkan ulang halaman cart dengan pesannya
 * (tanpa redirect, sama seperti cart.php lama).
 */
final readonly class RemoveCartItemController
{
    public function __construct(
        private RemoveCartItem $removeCartItem,
        private BuildCartPage $buildCartPage,
    ) {}

    public function __invoke(RemoveCartItemRequest $request): View|RedirectResponse
    {
        $userId = session(StartCustomerSession::SESSION_KEY . '.id');
        if ($userId === null) {
            return redirect(url(ShopRedirects::LOGIN_PATH));
        }

        $flash = $this->removeCartItem->handle((int) $userId, $request->payload());

        return view('shop.cart', $this->buildCartPage->handle((int) $userId) + $flash);
    }
}
