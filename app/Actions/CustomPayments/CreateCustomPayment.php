<?php

declare(strict_types=1);

namespace App\Actions\CustomPayments;

use App\Services\CurrencyService;
use App\Support\PaymentCurrencies;
use App\Support\ShippingCarriers;
use Illuminate\Support\Facades\DB;

/**
 * Pembayaran manual dari dashboard admin ("Payments"): admin memasukkan nominal
 * (USD atau mata uang lain, dikonversi ke USD), lalu membayar lewat PayPal. (dulu cpCreate() + cpCleanPayer())
 *
 * Nominal USD dihitung di SERVER saat pembayaran dibuat dan disimpan; PayPal selalu
 * ditagih dalam USD dari nilai tersimpan itu, bukan dari kiriman browser.
 */
final readonly class CreateCustomPayment
{
    public const MAX_USD = 100000.00;

    public const MIN_USD = 0.01;

    public const MIN_IDR = 1000;

    /** Detail pembayar (opsional): kolom → panjang maksimum. */
    public const PAYER_FIELDS = [
        'payer_name' => 150,
        'payer_email' => 150,
        'payer_phone' => 50,
    ];

    private const TITLE_MAX = 190;

    private const NOTES_MAX = 1000;

    private const REFERENCE_PREFIX = 'PAY-';

    public function __construct(
        private PaymentCurrencies $currencies,
        private FindCustomPayment $findCustomPayment,
        private CurrencyService $currencyService,
    ) {}

    /** @return array{0: ?array, 1: ?string} [baris, error] */
    /** @param string $shipping 'dhl' (internasional, PayPal USD) atau jne|jnt|paxel (lokal, Kasera IDR) */
    public function handle(string $title, float $amount, string $currency, array $payerInput = [], string $shipping = 'dhl', string $notes = ''): array
    {
        [$payer, $payerError] = $this->cleanPayer($payerInput);
        if ($payer === null) {
            return [null, $payerError];
        }

        $title = trim($title);
        if ($title === '') {
            return [null, 'Please enter what this payment is for.'];
        }
        if (! is_finite($amount) || $amount <= 0) {
            return [null, 'Amount must be greater than 0.'];
        }

        $conv = $this->currencies->convertToUsd($amount, $currency);
        if ($conv === null) {
            return [null, 'Unknown currency.'];
        }
        if ($conv['usd'] < self::MIN_USD) {
            return [null, 'Amount is too small (minimum is $0.01 USD).'];
        }
        if ($conv['usd'] > self::MAX_USD) {
            return [null, 'Amount is too large (maximum is $'.number_format(self::MAX_USD, 2).' USD).'];
        }

        $shipping = strtolower(trim($shipping));
        if (! in_array($shipping, ShippingCarriers::codes(), true)) {
            return [null, 'Please choose a shipping carrier.'];
        }
        // Kurir lokal (JNE/J&T/Paxel) ditagih dalam IDR lewat Kasera: nominal rupiah dipakai apa adanya bila diinput IDR.
        $amountIdr = null;
        if (ShippingCarriers::isLocal($shipping)) {
            $amountIdr = strtoupper(trim($currency)) === 'IDR' ? (int) round($amount) : (int) $this->currencyService->convertToIdr($conv['usd']);
            if ($amountIdr < self::MIN_IDR) {
                return [null, 'Amount is too small for local shipping (minimum is Rp '.number_format(self::MIN_IDR, 0, ',', '.').').'];
            }
        }

        $reference = self::REFERENCE_PREFIX.strtoupper(bin2hex(random_bytes(5)));
        DB::table('custom_payments')->insert($payer + [
            'reference' => $reference,
            'title' => mb_substr($title, 0, self::TITLE_MAX),
            'amount_usd' => number_format($conv['usd'], 2, '.', ''),
            'source_amount' => number_format($amount, 2, '.', ''),
            'source_currency' => strtoupper(trim($currency)),
            'exchange_rate' => $conv['rate'],
            'shipping_method' => $shipping,
            'notes' => ($notes = trim(mb_substr($notes, 0, self::NOTES_MAX))) === '' ? null : $notes,
            'amount_idr' => $amountIdr,
        ]);

        return [$this->findCustomPayment->handle($reference), null];
    }

    /** Bersihkan input pembayar: kosong → NULL. @return array{0: ?array, 1: ?string} [data, error] */
    public function cleanPayer(array $input): array
    {
        $payer = [];
        foreach (self::PAYER_FIELDS as $column => $length) {
            $value = mb_substr(trim((string) ($input[$column] ?? '')), 0, $length);
            $payer[$column] = $value === '' ? null : $value;
        }
        if ($payer['payer_email'] !== null && ! filter_var($payer['payer_email'], FILTER_VALIDATE_EMAIL)) {
            return [null, 'Please enter a valid email address.'];
        }

        return [$payer, null];
    }
}
