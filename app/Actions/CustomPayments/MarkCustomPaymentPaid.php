<?php

declare(strict_types=1);

namespace App\Actions\CustomPayments;

use Illuminate\Support\Facades\DB;

/** Tandai pembayaran manual lunas (idempotent). @return bool true kalau baru saja ditandai (bukan sudah lunas sebelumnya) */
final readonly class MarkCustomPaymentPaid
{
    public function handle(string $reference, string $provider): bool
    {
        return DB::table('custom_payments')
            ->where('reference', $reference)
            ->where('status', '<>', 'paid')
            ->update(['status' => 'paid', 'payment_provider' => $provider, 'paid_at' => DB::raw('NOW()')]) > 0;
    }
}
