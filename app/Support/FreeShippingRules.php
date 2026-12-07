<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Gratis ongkir, diatur dari admin (/admin/dashboard-free-shipping). (dulu includes/free_shipping.php)
 * Disimpan sebagai satu baris JSON di admin_settings (key "free_shipping"), seperti site lock.
 *
 * Aturan: kalau aktif, cakupan cocok (semua / domestik / internasional), dan subtotal barang (USD)
 * mencapai minimum, ongkir jadi 0. Checkout menghitung ulang di server, jadi nilai
 * dari browser tidak dipercaya.
 *
 * Baca/simpan: App\Actions\FreeShipping\{GetFreeShippingSettings, SaveFreeShippingSettings}.
 */
final readonly class FreeShippingRules
{
    public const KEY = 'free_shipping';

    public const SCOPE_ALL = 'all';

    public const SCOPE_DOMESTIC = 'domestic';

    public const SCOPE_INTERNATIONAL = 'international';

    public const SCOPES = [
        self::SCOPE_ALL => 'All orders (Indonesia & international)',
        self::SCOPE_DOMESTIC => 'Indonesia only',
        self::SCOPE_INTERNATIONAL => 'International only',
    ];

    /** shipping_mode checkout untuk pengiriman dalam negeri. */
    public const MODE_DOMESTIC = 'domestic';

    /** $mode: 'domestic' atau lainnya (= internasional), sama dengan shipping_mode di checkout. */
    public static function applies(array $settings, string $mode, float $subtotalUsd): bool
    {
        if (! $settings['enabled']) {
            return false;
        }
        $isDomestic = $mode === self::MODE_DOMESTIC;
        if (($settings['scope'] === self::SCOPE_DOMESTIC && ! $isDomestic) || ($settings['scope'] === self::SCOPE_INTERNATIONAL && $isDomestic)) {
            return false;
        }

        return $subtotalUsd + 0.000001 >= $settings['min_subtotal'];
    }

    /** Kalimat untuk pembeli, mis. "Free shipping within Indonesia on orders of $150 or more." Kosong kalau nonaktif. */
    public static function summary(array $settings): string
    {
        if (! $settings['enabled']) {
            return '';
        }
        $what = match ($settings['scope']) {
            self::SCOPE_DOMESTIC => 'Free shipping within Indonesia',
            self::SCOPE_INTERNATIONAL => 'Free international shipping',
            default => 'Free shipping',
        };
        $min = $settings['min_subtotal'] > 0
            ? ' on orders of $'.number_format($settings['min_subtotal'], fmod($settings['min_subtotal'], 1.0) == 0.0 ? 0 : 2).' or more'
            : ' on every order';

        return $what.$min.' (lowest-cost service of your chosen courier).';
    }
}
