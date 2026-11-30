<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Services\AdminAuth;
use Illuminate\Http\RedirectResponse;

/** GET /admin/logout → hapus sesi admin, kembali ke /admin/login. (dulu admin/logout.php) */
final class AdminLogoutController
{
    public function __construct(
        private readonly AdminAuth $auth,
    ) {}

    public function __invoke(): RedirectResponse
    {
        $this->auth->logout();

        return redirect(url('admin/login'));
    }
}
