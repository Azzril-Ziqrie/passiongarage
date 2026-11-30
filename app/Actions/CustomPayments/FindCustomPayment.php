<?php

declare(strict_types=1);

namespace App\Actions\CustomPayments;

use Illuminate\Support\Facades\DB;

/** Baris custom_payments berdasarkan reference (PAY-…), atau null. (dulu cpFind()) */
final readonly class FindCustomPayment
{
    /** @return array<string, mixed>|null */
    public function handle(string $reference): ?array
    {
        $row = DB::table('custom_payments')->where('reference', $reference)->first();

        return $row ? (array) $row : null;
    }
}
