<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use App\Actions\CustomPayments\FindCustomPayment;
use App\Services\AdminAuth;
use App\Services\CurrencyService;
use App\Support\PaymentCurrencies;
use App\Support\ShippingCarriers;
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
            'whatsappUrl' => $current !== null ? $this->whatsappUrl($current) : '',
            'notice' => (string) session('payment_notice', ''),
            'payable' => $current !== null && $current['status'] !== 'paid',
        ];
    }

    /** wa.me dengan pesan + link terisi. Tanpa nomor pembayar, WhatsApp membuka pilihan kontak. @param array<string, mixed> $payment */
    private function whatsappUrl(array $payment): string
    {
        $paxel = ShippingCarriers::isLocal($payment['shipping_method'] ?? 'dhl');
        $total = $paxel
            ? 'Rp '.number_format((float) ($payment['amount_idr'] ?? 0), 0, ',', '.')
            : '$'.number_format((float) $payment['amount_usd'], 2).' USD';
        $link = url('pay/'.$payment['reference']);
        $name = trim((string) ($payment['payer_name'] ?? ''));
        $text = $paxel
            ? 'Halo'.($name !== '' ? ' '.$name : '').', ini tagihan PassionGarage untuk '.$payment['title'].' ('.$total.'). Silakan bayar lewat link ini: '.$link
            : 'Hi'.($name !== '' ? ' '.$name : '').', here is your PassionGarage invoice for '.$payment['title'].' ('.$total.'). You can pay securely here: '.$link;

        $phone = preg_replace('/\D+/', '', (string) ($payment['payer_phone'] ?? '')) ?? '';
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1); // nomor lokal Indonesia
        }

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($text);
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