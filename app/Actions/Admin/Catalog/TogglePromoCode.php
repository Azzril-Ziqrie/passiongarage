<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\PromoCodeIdPayload;
use App\Models\PromoCode;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Balik status aktif kode promo (Enable/Disable). */
final readonly class TogglePromoCode
{
    public function handle(PromoCodeIdPayload $payload): void
    {
        try {
            PromoCode::query()->whereKey($payload->id)->update(['is_active' => DB::raw('1 - is_active')]);
        } catch (QueryException $e) {
            throw new CatalogActionException('Could not save: ' . $e->getMessage(), 0, $e);
        }
    }
}
