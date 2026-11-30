<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Aturan kode promo untuk checkout (semua nominal dalam USD) — bagian murni (tanpa database) dari includes/promo.php.
 *
 * Tipe:
 *   percent        potongan % dari subtotal (opsional batas potongan max_discount)
 *   fixed          potongan nominal USD dari subtotal
 *   free_shipping  ongkir digratiskan
 * Syarat umum: aktif, dalam rentang tanggal, belum melewati batas pemakaian, subtotal >= min_subtotal.
 *
 * Bagian yang menyentuh database: App\Actions\Promo\{FindPromoCode, ResolvePromoCode, ConsumePromoCode}.
 */
final readonly class PromoRules
{
    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    public const TYPE_FREE_SHIPPING = 'free_shipping';

    public const TYPES = [
        self::TYPE_PERCENT => 'Percent off',
        self::TYPE_FIXED => 'Fixed amount off',
        self::TYPE_FREE_SHIPPING => 'Free shipping',
    ];

    /** Sisa minimal yang harus dibayar pembeli: gateway (PayPal) menolak total 0. */
    public const MIN_PAYABLE = 0.01;

    private const CODE_PATTERN = '/^[A-Z0-9_-]{3,32}$/';

    /** Kode dinormalkan: huruf besar, tanpa spasi pinggir. */
    public static function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }

    /** Kode valid untuk disimpan: 3–32 karakter A-Z 0-9 _ - */
    public static function isValidCodeFormat(string $code): bool
    {
        return (bool) preg_match(self::CODE_PATTERN, $code);
    }

    /** Teks singkat untuk pembeli, mis. "10% off", "$5.00 off", "Free shipping". */
    public static function label(array|object $promo): string
    {
        $promo = dd_row($promo);
        switch ($promo['type']) {
            case self::TYPE_PERCENT:
                $label = rtrim(rtrim(number_format((float) $promo['value'], 2, '.', ''), '0'), '.').'% off';
                if ((float) ($promo['max_discount'] ?? 0) > 0) {
                    $label .= ' (up to '.ddFormatMoney((float) $promo['max_discount']).')';
                }

                return $label;
            case self::TYPE_FIXED:
                return ddFormatMoney((float) $promo['value']).' off';
            default:
                return 'Free shipping';
        }
    }

    /** Cek syarat promo. Mengembalikan pesan error untuk pembeli, atau null kalau boleh dipakai. */
    public static function check(array|object $promo, float $subtotal, ?int $now = null): ?string
    {
        $promo = dd_row($promo);
        $now = $now ?? time();

        if ((int) $promo['is_active'] !== 1) {
            return 'This promo code is not active.';
        }

        $start = ! empty($promo['starts_at']) ? strtotime((string) $promo['starts_at']) : false;
        $end = ! empty($promo['ends_at']) ? strtotime((string) $promo['ends_at']) : false;
        if ($start !== false && $now < $start) {
            return 'This promo code is not valid yet.';
        }
        if ($end !== false && $now > $end) {
            return 'This promo code has expired.';
        }

        $limit = $promo['usage_limit'];
        if ($limit !== null && $limit !== '' && (int) $promo['used_count'] >= (int) $limit) {
            return 'This promo code has reached its usage limit.';
        }

        $min = (float) $promo['min_subtotal'];
        if ($subtotal + 0.00001 < $min) {
            return 'Spend at least '.ddFormatMoney($min).' to use this promo code.';
        }

        return null;
    }

    /**
     * Potongan yang didapat dari sebuah promo.
     *
     * @return array{item: float, shipping: float, total: float}
     *                                                           item = potongan harga barang, shipping = potongan ongkir, total = keduanya.
     *                                                           Total tidak pernah membuat tagihan di bawah MIN_PAYABLE.
     */
    public static function discounts(array|object $promo, float $subtotal, float $shippingCost): array
    {
        $promo = dd_row($promo);
        $item = 0.0;
        $shipping = 0.0;

        if ($promo['type'] === self::TYPE_PERCENT) {
            $item = $subtotal * ((float) $promo['value'] / 100);
            $cap = (float) ($promo['max_discount'] ?? 0);
            if ($cap > 0) {
                $item = min($item, $cap);
            }
        } elseif ($promo['type'] === self::TYPE_FIXED) {
            $item = (float) $promo['value'];
        } elseif ($promo['type'] === self::TYPE_FREE_SHIPPING) {
            $shipping = max($shippingCost, 0.0);
        }

        $item = round(min($item, $subtotal), 2);
        $shipping = round($shipping, 2);

        // Sisakan minimal yang harus dibayar.
        $maxTotal = max($subtotal + max($shippingCost, 0.0) - self::MIN_PAYABLE, 0.0);
        if ($item + $shipping > $maxTotal) {
            $over = $item + $shipping - $maxTotal;
            $item = max($item - $over, 0.0);
            if ($item + $shipping > $maxTotal) {
                $shipping = max($maxTotal - $item, 0.0);
            }
        }

        $item = round($item, 2);
        $shipping = round($shipping, 2);

        return ['item' => $item, 'shipping' => $shipping, 'total' => round($item + $shipping, 2)];
    }

    /**
     * Keterangan potongan sebuah order untuk ditampilkan (email, invoice, admin), atau null kalau tidak ada.
     *
     * @return array{label: string, amount: float}|null
     */
    public static function orderDiscount(array|object $order): ?array
    {
        $order = dd_row($order);
        $amount = (float) ($order['discount_amount'] ?? 0);
        if ($amount <= 0) {
            return null;
        }

        $code = trim((string) ($order['promo_code'] ?? ''));

        return ['label' => $code !== '' ? 'Discount ('.$code.')' : 'Discount', 'amount' => $amount];
    }
}
