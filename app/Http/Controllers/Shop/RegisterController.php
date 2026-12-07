<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Actions\Shop\RegisterCustomer;
use App\Actions\Shop\StartCustomerSession;
use App\Http\Requests\Shop\RegisterRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Throwable;

/** POST /register: daftar + login lalu ke beranda; gagal → halaman register lagi dengan pesan error & isian lama. */
final readonly class RegisterController
{
    public function __construct(
        private RegisterCustomer $registerCustomer,
    ) {}

    public function __invoke(RegisterRequest $request): View|RedirectResponse
    {
        if (session()->has(StartCustomerSession::SESSION_KEY)) {
            return redirect(url(ShopRedirects::HOME_PATH));
        }

        try {
            $result = $this->registerCustomer->handle($request->payload());
            if ($result->succeeded()) {
                return redirect(url(ShopRedirects::HOME_PATH));
            }
            $error = $result->error;
        } catch (Throwable $e) {
            report($e);
            $error = 'Failed to register account. Please try again.';
        }

        return view('shop.register', RegisterFormValues::from(
            $request,
            $request->oldValue('full_name'),
            $request->oldValue('email'),
        ) + ['error' => $error]);
    }
}
