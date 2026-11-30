<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\SiteLock\SaveSiteLockSettings;
use App\Http\Requests\Admin\Content\SaveSiteLockRequest;
use Illuminate\Http\RedirectResponse;
use Throwable;

/** POST /admin/dashboard-site-lock — simpan status kunci, teks, dan (opsional) password baru. */
final class SaveSiteLockController
{
    public function __construct(
        private readonly SaveSiteLockSettings $saveSettings,
    ) {}

    public function __invoke(SaveSiteLockRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $page = redirect(url('admin/dashboard-site-lock'));

        try {
            $this->saveSettings->handle($payload->enabled, $payload->message, $payload->newPassword);
        } catch (Throwable $e) {
            return $page->with('error', $e->getMessage());
        }

        return $page->with('message', $payload->newPassword !== null
            ? 'Site lock saved. Visitors must enter the new password.'
            : 'Site lock saved.');
    }
}
