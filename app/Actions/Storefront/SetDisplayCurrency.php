<?php

declare(strict_types=1);

namespace App\Actions\Storefront;

use App\Services\CurrencyService;

/**
 * Atur mata uang TAMPILAN (estimasi harga). Tagihan & order tetap USD. (dulu set-currency.php)
 * Kunci sesi sama dengan versi lama: display_currency, currency_prompt_done.
 */
final readonly class SetDisplayCurrency
{
    public function __construct(
        private CurrencyService $currency,
    ) {}

    /** @return string kode mata uang yang disimpan */
    public function handle(string $requested): string
    {
        $to    = strtoupper(trim($requested));
        $rates = $this->currency->exchangeRates();

        $code = ($to !== CurrencyService::BASE_CURRENCY && $rates && !empty($rates[$to]))
            ? $to
            : CurrencyService::BASE_CURRENCY;

        session([
            'display_currency'     => $code,
            'currency_prompt_done' => true, // jangan tanya lagi di sesi ini
        ]);

        return $code;
    }
}
