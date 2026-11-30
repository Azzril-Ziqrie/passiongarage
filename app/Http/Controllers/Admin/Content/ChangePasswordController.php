<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\ChangeAdminPassword;
use App\Http\Requests\Admin\Content\ChangePasswordRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard — form "Change password" (dulu POST change_password ke admin/dashboard.php). */
final class ChangePasswordController
{
    public function __construct(
        private readonly ChangeAdminPassword $changePassword,
    ) {}

    public function __invoke(ChangePasswordRequest $request): RedirectResponse
    {
        $result = $this->changePassword->handle($request->payload());

        return redirect()->to(url('admin/dashboard') . '#change-password')->with(array_filter([
            'pw_message' => $result->message,
            'pw_error'   => $result->error,
        ], static fn (?string $value): bool => $value !== null));
    }
}
