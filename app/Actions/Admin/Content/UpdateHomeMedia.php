<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Http\Payloads\Admin\Content\HomeMediaPayload;
use App\Support\MediaFiles;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Ubah item homepage media; file baru (opsional) menggantikan dan menghapus file lama, ukuran ikut diperbarui.
 * (dulu action update di admin/dashboard-home-media.php)
 */
final readonly class UpdateHomeMedia
{
    public function __construct(
        private CreateHomeMedia $createHomeMedia,
    ) {}

    public function handle(HomeMediaPayload $payload): ContentActionResult
    {
        try {
            // sama dengan versi lama: file baru disimpan dulu, baru item dicari
            $newMedia = $this->createHomeMedia->store($payload->media, $payload->placement);

            $oldMedia = DB::table('home_media')->where('id', $payload->itemId)->value('media');
            if ($oldMedia === null) {
                throw new RuntimeException('Item not found.');
            }

            $columns = $payload->toArray() + ['media' => $newMedia ?? (string) $oldMedia];
            if ($newMedia !== null) {
                [$columns['width'], $columns['height']] = MediaFiles::imageSize($newMedia);
            }
            DB::table('home_media')->where('id', $payload->itemId)->update($columns);

            if ($newMedia !== null) {
                MediaFiles::delete((string) $oldMedia);
            }

            return ContentActionResult::success('Item saved.');
        } catch (Throwable $e) {
            return ContentActionResult::failure($e->getMessage());
        }
    }
}
