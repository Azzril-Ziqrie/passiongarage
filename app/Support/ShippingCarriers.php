<?php

declare(strict_types=1);

namespace App\Support;

/** Kurir untuk link pembayaran: DHL / POS = internasional (PayPal, USD); JNE / J&T / Paxel = lokal (Kasera, IDR). */
final class ShippingCarriers
{
    public const INTERNATIONAL = ['dhl' => 'DHL', 'pos' => 'POS Indonesia'];

    public const LOCAL = ['jne' => 'JNE', 'jnt' => 'J&T', 'paxel' => 'Paxel'];

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::INTERNATIONAL + self::LOCAL);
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
