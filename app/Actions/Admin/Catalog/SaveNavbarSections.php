<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Content\NavbarSectionsPayload;
use App\Models\Category;
use Illuminate\Support\Facades\DB;

/** Simpan nama dan status "menu sendiri di navbar" tiap kategori. Slug (URL) tidak disentuh. */
final readonly class SaveNavbarSections
{
    public function handle(NavbarSectionsPayload $payload): void
    {
        DB::transaction(static function () use ($payload): void {
            foreach ($payload->names as $id => $name) {
                $changes = [
                    'nav_section' => in_array($id, $payload->navIds, true) ? 1 : 0,
                    'show_in_bar' => in_array($id, $payload->barIds, true) ? 1 : 0,
                ];
                if (isset($payload->orders[$id])) {
                    $changes['sort_order'] = $payload->orders[$id];
                }
                if ($name !== '') {
                    $changes['name'] = $name;
                }
                Category::query()->whereKey($id)->update($changes);
            }
        });
    }
}
