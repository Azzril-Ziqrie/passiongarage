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

        $bars = [];
        foreach (AnnouncementRules::BARS as $bar => $key) {
            // Simpan gagal → form bar itu menampilkan isian terakhir (sudah dirapikan), seperti versi lama.
            $failed = $alerts['error'] !== '' && $oldInput !== [] && ($oldInput['bar'] ?? 'top') === $bar;
            $bars[$bar] = $failed ? AnnouncementRules::normalize($oldInput) : $this->getSettings->handle($key);
        }

        return view('admin.content.announcement', $alerts + ['bars' => $bars]);
    }
}
