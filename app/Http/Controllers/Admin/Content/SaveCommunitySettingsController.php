<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\HomeMedia\SaveCommunitySettings;
use App\Http\Requests\Admin\Content\SaveCommunitySettingsRequest;
use Illuminate\Http\RedirectResponse;
use Throwable;

/** POST /admin/dashboard-home-media/community — simpan judul & posisi section Community. */
final class SaveCommunitySettingsController
{
    public function __construct(
        private readonly SaveCommunitySettings $saveSettings,
    ) {}

    public function __invoke(SaveCommunitySettingsRequest $request): RedirectResponse
    {
        $page = redirect(url('admin/dashboard-home-media'));

        try {
            $this->saveSettings->handle(
                (string) $request->input('community_title', ''),
                (int) $request->input('products_before', 0),
            );
        } catch (Throwable $e) {
            return $page->with('error', $e->getMessage());
        }

        return $page->with('message', 'Community section saved.');
    }
}
