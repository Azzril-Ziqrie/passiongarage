<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Support\PromoRules;
use Illuminate\Support\Facades\DB;

/** Baris promo_codes berdasarkan kode (dinormalkan), atau null. (dulu promoFind()) */
final readonly class FindPromoCode
{
    /** @return array<string, mixed>|null */
    public function handle(string $code): ?array
    {
        $row = DB::table('promo_codes')->where('code', PromoRules::normalizeCode($code))->first();

        return $row ? (array) $row : null;
    }
}
