<?php

declare(strict_types=1);

namespace App\Services;

use PaypalServerSdkLib\Authentication\ClientCredentialsAuthCredentialsBuilder;
use PaypalServerSdkLib\Environment;
use PaypalServerSdkLib\PaypalServerSdkClient;
use PaypalServerSdkLib\PaypalServerSdkClientBuilder;

/**
 * PayPal: client SDK (dulu bootstrap-paypal.php + konstanta PAYPAL_* di config/database.php) dan
 * aturan nominal/validasi capture (dulu ddPaypalCharge() & ddValidatePaypalCapture() di includes/order_payment.php).
 * Konfigurasi: config('passion.paypal') — mode ('live'/'sandbox'), client_id, client_secret.
 */
final readonly class PayPalService
{
    public const MODE_SANDBOX = 'sandbox';

    public const CURRENCY = 'USD';

    private const COMPLETED = 'COMPLETED';

    public function __construct(
        private CurrencyService $currency,
    ) {}

    public function clientId(): string
    {
        return (string) config('passion.paypal.client_id', '');
    }

    public function mode(): string
    {
        return (string) config('passion.paypal.mode', 'live');
    }

    /** Client PayPal Server SDK (dulu $paypalClient dari bootstrap-paypal.php). */
    public function client(): PaypalServerSdkClient
    {
        return PaypalServerSdkClientBuilder::init()
            ->clientCredentialsAuthCredentials(
                ClientCredentialsAuthCredentialsBuilder::init(
                    $this->clientId(),
                    (string) config('passion.paypal.client_secret', '')
                )
            )
            ->environment($this->mode() === self::MODE_SANDBOX ? Environment::SANDBOX : Environment::PRODUCTION)
            ->build();
    }

    /**
     * Mata uang & nominal yang ditagihkan PayPal untuk sebuah order: selalu USD.
     * Order lama bermata uang IDR (sebelum toko USD saja) dikonversi memakai kurs rateFromIdr.
     *
     * @return array{currency: string, value: string}
     */
    public function charge(array|object $order): array
    {
        $order = dd_row($order);
        $total = (float) $order['grand_total'];
        if ($this->currency->orderCurrency($order) === 'IDR') {
            $total = $this->currency->convertFromIdr($total);
        }

        return ['currency' => self::CURRENCY, 'value' => number_format($total, 2, '.', '')];
    }

    /**
     * Validasi hasil capture PayPal terhadap order kita. Mengembalikan pesan error, atau null kalau valid.
     * Mencegah capture milik order lain / nominal salah dipakai untuk melunasi order ini.
     */
    public function validateCapture(
        array|object $order,
        ?string $orderStatus,
        ?string $referenceId,
        ?string $captureStatus,
        ?string $amountValue,
        ?string $amountCurrency
    ): ?string {
        $order = dd_row($order);
        if (strtoupper((string) $orderStatus) !== self::COMPLETED) {
            return 'PayPal order is not completed.';
        }
        if ((string) $referenceId !== (string) $order['order_number']) {
            return 'PayPal transaction does not belong to this order.';
        }
        if (strtoupper((string) $captureStatus) !== self::COMPLETED) {
            return 'PayPal capture is not completed.';
        }
        // Mata uang & nominal yang diharapkan dihitung ulang dari order di database (lihat charge()).
        $expected = $this->charge($order);
        if (strtoupper((string) $amountCurrency) !== $expected['currency']) {
            return 'PayPal currency does not match the order.';
        }
        if (number_format((float) $amountValue, 2, '.', '') !== $expected['value']) {
            return 'PayPal amount does not match the order total.';
        }

        return null;
    }
}
