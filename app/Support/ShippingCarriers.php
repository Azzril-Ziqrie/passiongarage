<?php

declare(strict_types=1);

namespace App\Support;

/** Kurir untuk link pembayaran: DHL = internasional (PayPal, USD); Paxel = lokal (Kasera, IDR). */
final class ShippingCarriers
{
    public const INTERNATIONAL = ['dhl' => 'DHL', 'pos' => 'POS Indonesia'];

    public const LOCAL = ['jne' => 'JNE', 'jnt' => 'J&T', 'paxel' => 'Paxel'];

    /** Kurir yang bisa dipilih untuk invoice baru. Sisanya hanya dikenali untuk invoice lama. */
    public const OFFERED = ['dhl', 'pos', 'paxel'];

    /** @return list<string> */
    public static function codes(): array
    {
        return self::OFFERED;
    }

    public static function isLocal(?string $code): bool
    {
        return isset(self::LOCAL[strtolower((string) $code)]);
    }

    /** "JNE · Domestic" / "DHL · International" */
    public static function label(?string $code): string
    {
        $code = strtolower((string) $code);

        return (self::LOCAL[$code] ?? self::INTERNATIONAL[$code] ?? 'DHL').(self::isLocal($code) ? ' · Domestic' : ' · International');
    }
}
