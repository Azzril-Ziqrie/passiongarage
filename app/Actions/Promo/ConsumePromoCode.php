<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use Illuminate\Support\Facades\DB;

/**
 * Pakai 1 kuota promo secara atomik (aman dari balapan dua pembeli di kuota terakhir).
 * Panggil di dalam transaksi pembuatan order. false = kuota habis / promo nonaktif. (dulu promoConsume())
 */
final readonly class ConsumePromoCode
{
    public function handle(int $promoId): bool
    {
        $affected = DB::update(
            'UPDATE promo_codes SET used_count = used_count + 1
             WHERE id = ? AND is_active = 1 AND (usage_limit IS NULL OR used_count < usage_limit)',
            [$promoId]
        );

        return $affected === 1;
    }
}
