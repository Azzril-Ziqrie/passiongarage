<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\PromoCodeIdPayload;
use App\Models\PromoCode;
use Illuminate\Database\QueryException;

/** Hapus kode promo. Order lama tetap menyimpan kode & potongannya sendiri. */
final readonly class DeletePromoCode
{
    public function handle(PromoCodeIdPayload $payload): void
    {
        try {
            PromoCode::query()->whereKey($payload->id)->delete();
        } catch (QueryException $e) {
            throw new CatalogActionException('Could not save: ' . $e->getMessage(), 0, $e);
        }
    }
}
