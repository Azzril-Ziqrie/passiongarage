<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Http\Controllers\Admin\Content\Concerns\ReadsFlashAlerts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** GET /admin/dashboard-hero (?edit=id). (dulu admin/dashboard-hero.php) */
final class ShowHeroSlidesController
{
    use ReadsFlashAlerts;

    public function __invoke(Request $request): View
    {
        $slides = array_map(static fn (object $row): array => (array) $row, DB::table('hero_slides')
            ->select(['id', 'title', 'subtitle', 'button_text', 'button_link', 'image', 'sort_order', 'is_active', 'created_at', 'updated_at'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->all());

        $editId = (int) $request->query('edit', '0');
        $editing = null;
        if ($editId > 0) {
            $row = DB::table('hero_slides')->where('id', $editId)->first();
            $editing = $row !== null ? (array) $row : null;
        }

        return view('admin.content.hero', $this->alerts($request) + [
            'slides'  => $slides,
            'editing' => $editing,
        ]);
    }
}
