<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\StoreCustomSizePayload;
use App\Models\Size;
use Throwable;

/** Tambah ukuran baru ke master sizes. */
final readonly class CreateCustomSize
{
    public function handle(StoreCustomSizePayload $payload): void
    {
        try {
            Size::query()->insert(['name' => $payload->name, 'sort_order' => $payload->sortOrder]);
        } catch (Throwable $e) {
            throw new CatalogActionException('Failed to add size. It might already exist.', 0, $e);
        }
    }
}
