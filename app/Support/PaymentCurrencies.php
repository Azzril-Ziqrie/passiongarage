<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\CurrencyService;

/**
 * Mata uang untuk pembayaran manual admin ("Payments"). (dulu cpCurrencies() & cpConvertToUsd() di includes/custom_payment.php)
 */
final readonly class PaymentCurrencies
{
    public function __construct(
        private CurrencyService $currency,
    ) {}

    /**
     * Mata uang yang bisa dipilih: USD + semua kurs live. Tanpa API key hanya USD (+ IDR dari kurs cadangan).
     *
     * @return array<string,float> kode → jumlah per 1 USD
     */
    public function all(): array
    {
        $rates = $this->currency->exchangeRates() ?: [];
        $rates = array_filter($rates, static fn (mixed $r): bool => is_numeric($r) && (float) $r > 0);
        if (! isset($rates['IDR'])) {
            $rates['IDR'] = $this->currency->rateFromIdr();
        }
        $rates[CurrencyService::BASE_CURRENCY] = 1.0;
        ksort($rates);

        return array_map('floatval', $rates);
    }

    /**
     * Konversi nominal mata uang apa pun ke USD (2 desimal).
     *
     * @return array{usd: float, rate: float}|null null kalau mata uang tidak dikenal
     */
    public function convertToUsd(float $amount, string $currency): ?array
    {
        $code = strtoupper(trim($currency));
        $rates = $this->all();
        if (! isset($rates[$code])) {
            return null;
        }
        $rate = $rates[$code];

        return ['usd' => round($amount / $rate, 2), 'rate' => $rate];
    }
}
