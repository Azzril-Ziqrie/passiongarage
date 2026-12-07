<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\HomeMedia\GetCommunitySettings;
use App\Http\Controllers\Admin\Content\Concerns\ReadsFlashAlerts;
use App\Support\HomeMediaRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** GET /admin/dashboard-community (?edit=id) — kartu "you and passiongarage" di beranda. */
final class ShowCommunityController
{
    use ReadsFlashAlerts;

    public function __construct(
        private readonly GetCommunitySettings $getCommunitySettings,
    ) {}

    public function __invoke(Request $request): View
    {
        $cards = DB::table('home_media')->where('placement', HomeMediaRenderer::COMMUNITY_PLACEMENT);
        $editId = (int) $request->query('edit', '0');
        $editing = $editId > 0 ? (clone $cards)->where('id', $editId)->first() : null;

        return view('admin.content.community', $this->alerts($request) + [
            'items' => $cards->orderBy('sort_order')->orderBy('id')->get()->map(static fn (object $row): array => (array) $row)->all(),
            'editing' => $editing !== null ? (array) $editing : null,
            'community' => $this->getCommunitySettings->handle(),
        ]);
    }
}
