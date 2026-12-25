<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\FreeShipping\GetFreeShippingSettings;
use App\Models\OrderItem;
use App\Services\CurrencyService;
use App\Services\KaseraClient;
use App\Services\PayPalService;
use App\Services\ShippingService;
use App\Support\FreeShippingRules;

/**
 * Data view resources/views/checkout/show.blade.php: form checkout (keranjang) atau halaman pembayaran (order).
 * (dulu bagian "state" + persiapan tampilan di checkout.php)
 */
final readonly class BuildCheckoutPage
{
    /** Kurir domestik (kode => label). */
    public const DOMESTIC_COURIERS = ['jne' => 'JNE', 'jnt' => 'J&T'];

    /** Bank transfer manual + upload bukti: disembunyikan sementara; ubah ke true untuk mengaktifkan lagi. */
    public const MANUAL_TRANSFER_ENABLED = false;

    private const DEFAULT_FORM = [
        'full_name' => '', 'email' => '', 'phone' => '', 'shipping_mode' => 'domestic', 'country_code' => 'ID',
        'country_name' => 'Indonesia', 'address_line_1' => '', 'address_line_2' => '',
        'city' => '', 'state' => '', 'postal_code' => '',
        'courier_code' => '', 'courier_service' => '', 'shipping_cost' => '0', 'notes' => '', 'promo_code' => '',
    ];

    public function __construct(
        private CurrencyService $currency,
        private KaseraClient $kasera,
        private PayPalService $paypal,
        private ShippingService $shipping,
        private GetFreeShippingSettings $getFreeShippingSettings,
    ) {}

    /**
     * @param list<array<string, mixed>> $cartItems
     * @param array<string, mixed>|null $payOrder order di mode bayar (/checkout?order=…)
     * @param array<string, string>|null $submittedForm isi form yang gagal disubmit (ditampilkan ulang)
     * @param bool $changeMethod ?change=1: pilih metode lain walau QRIS/VA sudah dibuat
     * @return array<string, mixed>
     */
    public function handle(
        CheckoutMode $mode,
        array $cartItems,
        ?array $payOrder,
        ?array $submittedForm = null,
        string $error = '',
        string $payError = '',
        bool $changeMethod = false,
    ): array {
        $subtotal = CheckoutCart::subtotal($cartItems);
        $freeShipping = $this->getFreeShippingSettings->handle();

        $sessionUser = session('user');
        $sessionUser = is_array($sessionUser) ? $sessionUser : [];
        $form = $submittedForm ?? array_merge(self::DEFAULT_FORM, [
            'full_name' => (string) ($sessionUser['full_name'] ?? ''),
            'email' => (string) ($sessionUser['email'] ?? ''),
        ]);
        // Form gagal: total awal = subtotal + ongkir dari browser (seperti versi lama).
        $grandTotal = $submittedForm !== null ? $subtotal + (float) $form['shipping_cost'] : $subtotal;

        $isBuyNow = $mode === CheckoutMode::BuyNow;
        $backToProductUrl = url('shop');
        $firstSlug = (string) ($cartItems[0]['slug'] ?? '');
        if ($firstSlug !== '') {
            $backToProductUrl = url('product') . '?slug=' . urlencode($firstSlug);
        }

        return array_merge([
            'pageTitle' => $isBuyNow ? 'Checkout Now' : 'Checkout',
            'backToProductUrl' => $backToProductUrl,
            'isBuyNow' => $isBuyNow,
            'checkoutMode' => $mode->value,
            'cartItems' => $cartItems,
            'subtotal' => $subtotal,
            'currency' => CurrencyService::BASE_CURRENCY,
            'grandTotal' => $grandTotal,
            'totalWeightGram' => CheckoutCart::totalWeightGram($cartItems),
            'rateFromIdr' => $this->currency->rateFromIdr(),
            'form' => $form,
            'error' => $error,
            'message' => '',
            'internationalShippingEnabled' => PlaceOrder::INTERNATIONAL_SHIPPING_ENABLED,
            'domesticCouriers' => self::DOMESTIC_COURIERS,
            // Internasional: kurir RajaOngkir (lihat ShippingService)
            'internationalCouriers' => $this->shipping->intlCouriers(),
            'freeShipping' => $freeShipping,
            'freeShippingNote' => FreeShippingRules::summary($freeShipping),
            'paypalClientId' => $this->paypal->clientId(),
            'manualTransferEnabled' => self::MANUAL_TRANSFER_ENABLED,
        ], $this->paymentData($payOrder, $payError, $changeMethod));
    }

    /**
     * @param array<string, mixed>|null $payOrder
     * @return array<string, mixed>
     */
    private function paymentData(?array $payOrder, string $payError, bool $changeMethod): array
    {
        $data = [
            'payOrder' => $payOrder,
            'payError' => $payError,
            'payIsPaid' => false,
            'payCharge' => ['currency' => PayPalService::CURRENCY, 'value' => '0.00'],
            'payStatusLabel' => '',
            'payCurrency' => CurrencyService::BASE_CURRENCY,
            'payItems' => [],
            'showKasera' => false,
            'kData' => [],
            'kPay' => [],
            'kMethod' => '',
            'kLabel' => '',
            'kIsQris' => false,
            'kSteps' => [],
            'kExpiresAt' => '',
            'kAmountIdr' => 0,
            'kDeliveryDate' => null,
            'kaseraEnabled' => $this->kasera->isEnabled(),
            'kaseraMethods' => [],
        ];
        if ($payOrder === null) {
            return $data;
        }

        $paymentStatus = strtolower((string) $payOrder['payment_status']);
        $payIsPaid = $paymentStatus === 'paid';

        // Data QRIS / VA langsung dari Kasera (disimpan saat transaksi dibuat).
        $kMethod = (string) ($payOrder['kasera_payment_method'] ?? '');
        $kData = json_decode((string) ($payOrder['kasera_payment_data'] ?? ''), true);
        $kData = is_array($kData) ? $kData : [];
        $methods = $this->kasera->paymentMethods();
        $showKasera = !$payIsPaid
            && $paymentStatus === 'pending'
            && isset($methods[$kMethod]) && !empty($kData['payment'])
            && !$changeMethod;

        // Metode Kasera yang aktif di akun hanya diambil bila daftar metode ditampilkan.
        $listMethods = !$payIsPaid && !$showKasera && $data['kaseraEnabled'];

        return array_merge($data, [
            'payIsPaid' => $payIsPaid,
            'payCharge' => $this->paypal->charge($payOrder),
            'payStatusLabel' => strtoupper(str_replace('_', ' ', (string) $payOrder['payment_status'])),
            'payCurrency' => $this->currency->orderCurrency($payOrder), // 'USD'; 'IDR' hanya untuk order lama
            'payItems' => OrderItem::query()
                ->where('order_id', $payOrder['id'])
                ->orderBy('id')
                ->get(['product_name', 'size_name', 'quantity', 'line_total', 'thumbnail'])
                ->map(static fn (OrderItem $item): array => $item->getAttributes())
                ->all(),
            'showKasera' => $showKasera,
            'kData' => $kData,
            'kPay' => $showKasera && is_array($kData['payment']) ? $kData['payment'] : [],
            'kMethod' => $kMethod,
            'kLabel' => $showKasera ? $methods[$kMethod] : '',
            'kIsQris' => $kMethod === 'qris',
            'kSteps' => is_array($kData['instructions']['steps'] ?? null) ? $kData['instructions']['steps'] : [],
            'kExpiresAt' => (string) ($kData['expires_at'] ?? ''),
            'kAmountIdr' => $this->kasera->amountIdr($payOrder), // nominal yang benar-benar ditagih Kasera (selalu IDR)
            'kDeliveryDate' => $data['kaseraEnabled']
                ? $this->kasera->deliveryDate($this->kasera->amountIdr($payOrder), $payOrder['created_at'] ?? null)
                : null,
            'kaseraMethods' => $listMethods ? $this->kasera->enabledMethods() : [],
        ]);
    }
}
