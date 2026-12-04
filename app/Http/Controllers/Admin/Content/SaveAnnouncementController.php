<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Announcement\SaveAnnouncementSettings;
use App\Http\Requests\Admin\Content\SaveAnnouncementRequest;
use App\Support\AnnouncementRules;
use Illuminate\Http\RedirectResponse;
use Throwable;

/** POST /admin/dashboard-announcement — simpan pengaturan announcement bar. */
final class SaveAnnouncementController
{
    public function __construct(
        private readonly SaveAnnouncementSettings $saveSettings,
    ) {}

    public function __invoke(SaveAnnouncementRequest $request): RedirectResponse
    {
        $page = redirect(url('admin/dashboard-announcement'));

        try {
            $this->saveSettings->handle($request->payload()->toArray(), AnnouncementRules::BARS[$request->bar()]);
        } catch (Throwable $e) {
            return $page->withInput()->with('error', $e->getMessage());
        }

        return $page->with('message', 'Announcement saved.');
    }
}
