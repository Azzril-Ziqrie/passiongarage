<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\HomeMedia\GetCommunitySettings;
use App\Http\Controllers\Admin\Content\Concerns\ReadsFlashAlerts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** GET /admin/dashboard-home-media (?edit=id). (dulu admin/dashboard-home-media.php) */
final class ShowHomeMediaController
{
    use ReadsFlashAlerts;

    public function __construct(
        private readonly GetCommunitySettings $getCommunitySettings,
    ) {}

    public function __invoke(Request $request): View
    {
        $items = array_map(static fn (object $row): array => (array) $row, DB::table('home_media')
            ->orderBy('placement')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->all());

        $editId = (int) $request->query('edit', '0');
        $editing = null;
        if ($editId > 0) {
            $row = DB::table('home_media')->where('id', $editId)->first();
            $editing = $row !== null ? (array) $row : null;
        }

        return view('admin.content.home-media', $this->alerts($request) + [
            'items'   => $items,
            'editing' => $editing,
            'community' => $this->getCommunitySettings->handle(),
        ]);
    }
}
