<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Actions\Shop\EndCustomerSession;
use Illuminate\Http\RedirectResponse;

/** /logout (dulu logout.php): hapus seluruh sesi lalu ke halaman login (lihat ShopRedirects::LOGIN_PATH). */
final readonly class LogoutController
{
    public function __construct(
        private EndCustomerSession $endCustomerSession,
    ) {}

    public function __invoke(): RedirectResponse
    {
        $this->endCustomerSession->handle();

        return redirect(url(ShopRedirects::LOGIN_PATH));
    }
}
