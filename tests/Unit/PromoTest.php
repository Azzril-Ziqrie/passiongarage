<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\PromoRules;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Uji logika murni kode promo (tanpa database). (dulu tests/promo_test.php)
 * Memakai Tests\TestCase karena label() memformat uang lewat helper ddFormatMoney() (CurrencyService dari container).
 */
final class PromoTest extends TestCase
{
    private const FLOAT_DELTA = 0.005;

    /** @param array<string, mixed> $overrides */
    private static function promo(array $overrides = []): array
    {
        return array_merge([
            'id' => 1, 'code' => 'T', 'type' => 'percent', 'value' => 10, 'max_discount' => null,
            'min_subtotal' => 0, 'starts_at' => null, 'ends_at' => null,
            'usage_limit' => null, 'used_count' => 0, 'is_active' => 1,
        ], $overrides);
    }

    private static function now(): int
    {
        return (int) strtotime('2026-06-15 12:00:00');
    }

    /** @return array<string, array{array<string, mixed>, float, ?string}> */
    public static function checkCases(): array
    {
        return [
            'aktif & tanpa syarat → boleh' => [[], 50.0, null],
            'nonaktif ditolak' => [['is_active' => 0], 50.0, 'This promo code is not active.'],
            'belum mulai ditolak' => [['starts_at' => '2026-07-01 00:00:00'], 50.0, 'This promo code is not valid yet.'],
            'kedaluwarsa ditolak' => [['ends_at' => '2026-06-01 00:00:00'], 50.0, 'This promo code has expired.'],
            'di dalam rentang tanggal boleh' => [['starts_at' => '2026-06-01 00:00:00', 'ends_at' => '2026-06-30 23:59:59'], 50.0, null],
            'kuota habis ditolak' => [['usage_limit' => 5, 'used_count' => 5], 50.0, 'This promo code has reached its usage limit.'],
            'kuota tersisa boleh' => [['usage_limit' => 5, 'used_count' => 4], 50.0, null],
            'di bawah minimal belanja ditolak' => [['min_subtotal' => 100], 99.99, 'Spend at least $100.00 to use this promo code.'],
            'tepat minimal belanja boleh' => [['min_subtotal' => 100], 100.0, null],
        ];
    }

    /** @param array<string, mixed> $overrides */
    #[DataProvider('checkCases')]
    public function test_check(array $overrides, float $subtotal, ?string $expected): void
    {
        $this->assertSame($expected, PromoRules::check(self::promo($overrides), $subtotal, self::now()));
    }

    /** @return array<string, array{array<string, mixed>, float, float, string, float}> */
    public static function discountCases(): array
    {
        return [
            'percent 10% dari 80' => [[], 80.0, 10.0, 'item', 8.0],
            'percent tidak menyentuh ongkir' => [[], 80.0, 10.0, 'shipping', 0.0],
            'percent dibatasi max_discount' => [['value' => 50, 'max_discount' => 15], 100.0, 0.0, 'item', 15.0],
            'fixed $5' => [['type' => 'fixed', 'value' => 5], 80.0, 10.0, 'item', 5.0],
            'fixed tidak melebihi subtotal' => [['type' => 'fixed', 'value' => 500], 40.0, 0.0, 'item', 39.99],
            'free shipping = seluruh ongkir' => [['type' => 'free_shipping'], 80.0, 12.5, 'shipping', 12.5],
            'free shipping tanpa potongan barang' => [['type' => 'free_shipping'], 80.0, 12.5, 'item', 0.0],
            'free shipping sebelum ongkir dipilih = 0' => [['type' => 'free_shipping'], 80.0, 0.0, 'total', 0.0],
        ];
    }

    /** @param array<string, mixed> $overrides */
    #[DataProvider('discountCases')]
    public function test_discounts(array $overrides, float $subtotal, float $shipping, string $key, float $expected): void
    {
        $this->assertEqualsWithDelta($expected, PromoRules::discounts(self::promo($overrides), $subtotal, $shipping)[$key], self::FLOAT_DELTA);
    }

    public function test_full_discount_without_shipping_leaves_minimum_payable(): void
    {
        $total = PromoRules::discounts(self::promo(['value' => 100]), 30.0, 0.0)['total'];
        $this->assertEqualsWithDelta(0.01, 30.0 - $total, self::FLOAT_DELTA);
    }

    public function test_full_discount_only_cuts_items_shipping_still_paid(): void
    {
        $total = PromoRules::discounts(self::promo(['value' => 100]), 30.0, 5.0)['total'];
        $this->assertEqualsWithDelta(5.0, 35.0 - $total, self::FLOAT_DELTA);
    }

    public function test_fixed_above_subtotal_shipping_still_paid(): void
    {
        $total = PromoRules::discounts(self::promo(['type' => 'fixed', 'value' => 35]), 30.0, 5.0)['total'];
        $this->assertEqualsWithDelta(5.0, 35.0 - $total, self::FLOAT_DELTA);
    }

    public function test_amount_due_never_negative(): void
    {
        $total = PromoRules::discounts(self::promo(['type' => 'fixed', 'value' => 999]), 20.0, 3.0)['total'];
        $this->assertGreaterThanOrEqual(0.0, 20.0 + 3.0 - $total);
    }

    public function test_code_format(): void
    {
        $this->assertSame('WELCOME10', PromoRules::normalizeCode('  welcome10 '));
        $this->assertTrue(PromoRules::isValidCodeFormat('WELCOME-10'));
        $this->assertFalse(PromoRules::isValidCodeFormat('AB'));
        $this->assertFalse(PromoRules::isValidCodeFormat('A B C'));
    }

    public function test_labels(): void
    {
        $this->assertSame('15% off', PromoRules::label(self::promo(['value' => 15])));
        $this->assertSame('$5.00 off', PromoRules::label(self::promo(['type' => 'fixed', 'value' => 5])));
        $this->assertSame('Free shipping', PromoRules::label(self::promo(['type' => 'free_shipping'])));
    }

    public function test_order_discount(): void
    {
        $this->assertNull(PromoRules::orderDiscount(['discount_amount' => '0.00', 'promo_code' => null]));
        $this->assertEquals(
            ['label' => 'Discount (WELCOME10)', 'amount' => 5.5],
            PromoRules::orderDiscount(['discount_amount' => '5.50', 'promo_code' => 'WELCOME10']),
        );
        $this->assertEquals(
            ['label' => 'Discount', 'amount' => 2.0],
            PromoRules::orderDiscount(['discount_amount' => '2.00']),
        );
    }
}
