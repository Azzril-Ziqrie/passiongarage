<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\AttemptAdminLogin;
use App\Actions\Admin\Content\CreateAdminPassword;
use App\Http\Requests\Admin\Content\AdminLoginRequest;
use App\Services\AdminAuth;
use Illuminate\Http\RedirectResponse;

/**
 * POST /admin/login — cek password admin, atau buat password pertama kalau belum ada (form "Create password").
 * (dulu blok POST di admin/login.php)
 */
final class AdminLoginController
{
    public function __construct(
        private readonly AdminAuth $auth,
        private readonly AttemptAdminLogin $attemptLogin,
        private readonly CreateAdminPassword $createPassword,
    ) {}

    public function __invoke(AdminLoginRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $next = $this->auth->safeNext($payload->next);

        if ($this->auth->isLoggedIn()) {
            return redirect(ShowAdminLoginController::nextUrl($next));
        }

        $error = $this->auth->needsSetup()
            ? $this->createPassword->handle($payload->newPassword, $payload->confirmPassword)
            : $this->attemptLogin->handle($payload->password);
        if ($error === null) {
            return redirect(ShowAdminLoginController::nextUrl($next));
        }

        return redirect(url('admin/login') . '?next=' . urlencode($next))->with('error', $error);
    }
}
