<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Announcement\GetAnnouncementSettings;
use App\Http\Controllers\Admin\Content\Concerns\ReadsFlashAlerts;
use App\Support\AnnouncementRules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/dashboard-announcement (dulu admin/dashboard-announcement.php). */
final class ShowAnnouncementController
{
    use ReadsFlashAlerts;

    public function __construct(
        private readonly GetAnnouncementSettings $getSettings,
    ) {}

    public function __invoke(Request $request): View
    {
        $alerts = $this->alerts($request);
        $oldInput = $request->session()->getOldInput();

        // Simpan gagal → form menampilkan isian terakhir (sudah dirapikan), seperti versi lama.
        $settings = $alerts['error'] !== '' && $oldInput !== []
            ? AnnouncementRules::normalize($oldInput)
            : $this->getSettings->handle();

        return view('admin.content.announcement', $alerts + ['a' => $settings]);
    }
}
