<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use App\Actions\CustomPayments\FindCustomPayment;
use App\Services\AdminAuth;
use App\Services\CurrencyService;
use App\Support\PaymentCurrencies;
use Illuminate\Support\Facades\DB;

/** Data halaman /admin/payments: form baru, pembayaran yang dibuka (?pay=REF), dan riwayat. */
final readonly class BuildPaymentsPage
{
    private const HISTORY_LIMIT = 50;

    public function __construct(
        private FindCustomPayment $findCustomPayment,
        private PaymentCurrencies $currencies,
        private CurrencyService $currency,
        private AdminAuth $adminAuth,
    ) {}

    /**
     * @param array<string, string> $form isian form terakhir (diisi ulang saat ada error)
     * @return array<string, mixed>
     */
    public function handle(string $reference, string $error = '', array $form = []): array
    {
        $reference = trim($reference);
        $current = $reference !== '' ? $this->findCustomPayment->handle($reference) : null;

        return [
            'error' => $error,
            'rates' => $this->currencies->all(),
            'hasLiveRates' => (bool) $this->currency->exchangeRates(),
            // Token header X-CSRF-Token untuk tombol PayPal (dulu ddAdminCsrf()).
            'csrf' => $this->adminAuth->csrf(),
            'current' => $current,
            'history' => $this->history(),
            'form' => $form,
            'formCurrency' => strtoupper((string) ($form['currency'] ?? 'USD')),
            'payable' => $current !== null && $current['status'] !== 'paid',
        ];
    }

    /** 50 pembayaran terakhir. @return list<array<string, mixed>> */
    private function history(): array
    {
        return DB::table('custom_payments')
            ->orderByDesc('id')
            ->limit(self::HISTORY_LIMIT)
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();
    }
}