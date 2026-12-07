<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\Checkout\Results\PlaceOrderResult;
use App\Actions\FreeShipping\GetFreeShippingSettings;
use App\Actions\Promo\ConsumePromoCode;
use App\Actions\Promo\ResolvePromoCode;
use App\Http\Payloads\Checkout\PlaceOrderPayload;
use App\Services\CurrencyService;
use App\Services\ShippingService;
use App\Support\FreeShippingRules;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Submit form checkout → order baru (payment_status = pending), lalu pembeli diarahkan ke halaman pembayaran.
 *
 * Urutan cek & pesan error sama persis dengan checkout.php lama. Nilai uang dari browser tidak dipercaya:
 * ongkir dihitung ulang di server (ComputeServerShippingCost), gratis ongkir & promo dihitung ulang,
 * stok dicek ulang, dan semua penulisan (order, kuota promo, item, log status) dalam satu transaksi.
 */
final readonly class PlaceOrder
{
    /** Set ke false untuk menonaktifkan pengiriman internasional (dulu $internationalShippingEnabled). */
    public const INTERNATIONAL_SHIPPING_ENABLED = true;

    public function __construct(
        private ComputeServerShippingCost $computeShipping,
        private ResolvePromoCode $resolvePromoCode,
        private ConsumePromoCode $consumePromoCode,
        private GetFreeShippingSettings $getFreeShippingSettings,
        private ValidateCheckoutStock $validateStock,
        private GenerateOrderNumber $generateOrderNumber,
        private CurrencyService $currency,
        private ShippingService $shipping,
    ) {}

    /**
     * @param list<array<string, mixed>> $cartItems hasil LoadCheckoutItems
     */
    public function handle(PlaceOrderPayload $payload, array $cartItems, ?int $userId): PlaceOrderResult
    {
        $form = $payload->form;
        $subtotal = CheckoutCart::subtotal($cartItems);
        $error = $this->validationError($payload, $cartItems, $subtotal, $serverShippingIdr, $promoResult);
        if ($error !== null) {
            return PlaceOrderResult::failed($error, $form);
        }

        if ($form['shipping_mode'] === ComputeServerShippingCost::MODE_DOMESTIC) {
            $form['country_code'] = 'ID';
            $form['country_name'] = 'Indonesia';
        }

        // Internasional: negara diambil dari daftar statis (bukan dari input browser); country_code = kode ISO.
        if ($form['shipping_mode'] !== ComputeServerShippingCost::MODE_DOMESTIC) {
            $country = $this->shipping->intlFindCountry($payload->destinationId);
            if ($country !== null) {
                $form['country_code'] = $country['code'];
                $form['country_name'] = $country['name'];
            }
        }

        // Pakai ongkir hasil hitung server, bukan nilai dari browser
        $shippingCost = $this->currency->convertFromIdr($serverShippingIdr);
        $promo = $promoResult['promo'];
        $discountTotal = $promoResult['discounts']['total'];
        $grandTotal = round($subtotal + $shippingCost - $discountTotal, 2);

        try {
            $this->validateStock->handle($cartItems);
            $orderNumber = $this->generateOrderNumber->handle();

            DB::transaction(function () use ($form, $payload, $userId, $orderNumber, $subtotal, $shippingCost, $promo, $discountTotal, $grandTotal, $cartItems): void {
                $orderId = (int) DB::table('orders')->insertGetId([
                    'order_number' => $orderNumber,
                    'user_id' => $userId,
                    'customer_type' => $userId !== null ? 'member' : 'guest',
                    'full_name' => $form['full_name'],
                    'email' => $form['email'],
                    'phone' => $form['phone'],
                    'country_code' => $form['country_code'],
                    'country_name' => $form['country_name'],
                    'address_line_1' => $form['address_line_1'],
                    'address_line_2' => $form['address_line_2'] !== '' ? $form['address_line_2'] : null,
                    'city' => $form['city'],
                    'state' => $form['state'] !== '' ? $form['state'] : null,
                    'postal_code' => $form['postal_code'],
                    'courier_code' => $form['courier_code'],
                    'courier_service' => $form['courier_service'],
                    'currency' => CurrencyService::BASE_CURRENCY,
                    'subtotal' => $subtotal,
                    'shipping_cost' => $shippingCost,
                    'promo_code' => $promo ? $promo['code'] : null,
                    'discount_amount' => $discountTotal,
                    'grand_total' => $grandTotal,
                    'payment_provider' => null,
                    'payment_status' => 'pending',
                    'fulfillment_status' => 'pending',
                    'notes' => $form['notes'] !== '' ? $form['notes'] : null,
                ]);

                // Kuota promo dipakai di transaksi yang sama: gagal → order ikut dibatalkan.
                if ($promo && !$this->consumePromoCode->handle((int) $promo['id'])) {
                    throw new RuntimeException('This promo code has reached its usage limit.');
                }

                foreach ($cartItems as $item) {
                    DB::table('order_items')->insert([
                        'order_id' => $orderId,
                        'product_id' => $item['product_id'],
                        'product_size_id' => $item['product_size_id'],
                        'product_name' => $item['name'],
                        'product_slug' => $item['slug'],
                        'size_name' => $item['size_name'] !== '' ? $item['size_name'] : null,
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                        'line_total' => $item['line_total'],
                        'thumbnail' => $item['thumbnail'],
                    ]);
                }

                DB::table('order_status_logs')->insert([
                    'order_id' => $orderId,
                    'status_type' => 'payment',
                    'status_value' => 'pending',
                    'notes' => 'Order created. Waiting for payment method selection.',
                ]);
            });
        } catch (QueryException $e) {
            report($e);

            return PlaceOrderResult::failed('Failed to create order. Please try again.', $form);
        } catch (Throwable $e) {
            return PlaceOrderResult::failed('Failed to create order: ' . $e->getMessage(), $form);
        }

        if ($payload->mode === CheckoutMode::BuyNow) {
            session()->forget('buy_now');
        } else {
            session()->put('guest_cart', []);
            if ($userId !== null) {
                DB::table('cart_items')
                    ->whereIn('cart_id', DB::table('carts')->select('id')->where('user_id', $userId)->where('status', 'active'))
                    ->delete();
            }
            // Layout mengosongkan keranjang di browser (localStorage) pada halaman berikutnya.
            session()->flash('cart_ordered', true);
        }

        return PlaceOrderResult::created($orderNumber, $form);
    }

    /**
     * Rantai cek lama (if/elseif). Mengisi $serverShippingIdr (sudah 0 bila gratis ongkir) dan $promoResult.
     *
     * @param list<array<string, mixed>> $cartItems
     * @param-out float $serverShippingIdr
     * @param-out array{promo: ?array, error: ?string, discounts: array{item: float, shipping: float, total: float}} $promoResult
     */
    private function validationError(PlaceOrderPayload $payload, array $cartItems, float $subtotal, ?float &$serverShippingIdr, ?array &$promoResult): ?string
    {
        $form = $payload->form;
        $selectedShippingCost = (float) $form['shipping_cost'];

        if (!$cartItems) {
            return 'No items available for checkout.';
        }
        if (!self::INTERNATIONAL_SHIPPING_ENABLED
            && ($form['shipping_mode'] !== ComputeServerShippingCost::MODE_DOMESTIC || strtoupper($form['country_code']) !== 'ID')
        ) {
            return 'International shipping is currently unavailable. We only ship within Indonesia for now.';
        }
        if ($form['full_name'] === '' || $form['email'] === '' || $form['phone'] === ''
            || $form['country_code'] === '' || $form['address_line_1'] === ''
            || $form['city'] === '' || $form['postal_code'] === ''
        ) {
            return 'Please complete all required fields.';
        }
        if ($form['courier_code'] === '' || $form['courier_service'] === '') {
            return 'Please calculate shipping and choose a courier service.';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Please enter a valid email address.';
        }
        if ($selectedShippingCost < 0) {
            return 'Invalid shipping amount.';
        }

        $serverShippingIdr = $this->computeShipping->handle(
            $form['shipping_mode'],
            $payload->destinationId,
            $form['courier_code'],
            $form['courier_service'],
            CheckoutCart::totalWeightGram($cartItems),
            $cheapestIdr,
        );
        if ($serverShippingIdr === null) {
            return 'Could not verify the shipping cost. Please re-select your destination and courier service.';
        }

        // Gratis ongkir hanya untuk layanan termurah: ongkir server jadi 0 sebelum promo & total dihitung.
        if ($cheapestIdr !== null && $serverShippingIdr <= $cheapestIdr
            && FreeShippingRules::applies($this->getFreeShippingSettings->handle(), $form['shipping_mode'], $subtotal)
        ) {
            $serverShippingIdr = 0.0;
        }
        if ($serverShippingIdr < 0) {
            return 'Invalid shipping amount.';
        }

        $promoResult = $this->resolvePromoCode->handle(
            $payload->promoCode,
            $subtotal,
            $this->currency->convertFromIdr($serverShippingIdr),
        );
        return $promoResult['error'];
    }
}
