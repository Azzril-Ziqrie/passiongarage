<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Balik is_active (1 - is_active) satu baris konten: slide hero, item homepage media, foto lookbook.
 * (dulu action toggle / toggle_active di masing-masing halaman admin)
 */
final readonly class ToggleContentItem
{
    /** tabel → pesan sukses (sama dengan versi lama) */
    private const TABLES = [
        'hero_slides'     => 'Slide status updated.',
        'home_media'      => 'Status updated.',
        'lookbook_photos' => 'Photo status updated.',
    ];

    public function handle(string $table, int $id): ContentActionResult
    {
        if (!isset(self::TABLES[$table])) {
            throw new InvalidArgumentException('Unknown content table: ' . $table);
        }
        if ($id <= 0) {
            return ContentActionResult::silent();
        }
        DB::table($table)->where('id', $id)->update(['is_active' => DB::raw('1 - is_active')]);

        return ContentActionResult::success(self::TABLES[$table]);
    }
}
