<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Actions\Shop\StartCustomerSession;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** GET /register (dulu register.php). Sudah login → beranda. */
final readonly class ShowRegisterController
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if (session()->has(StartCustomerSession::SESSION_KEY)) {
            return redirect(url(ShopRedirects::HOME_PATH));
        }

        return view('shop.register', RegisterFormValues::from($request, '', '') + ['error' => '']);
    }
}
