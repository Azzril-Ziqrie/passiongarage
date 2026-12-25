<?php

declare(strict_types=1);

namespace App\Actions\CustomPayments;

use App\Services\KaseraClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Link pembayaran Paxel (lokal): buat transaksi Kasera (IDR) dengan halaman Kasera Checkout
 * dan kembalikan checkout_url. Nominal selalu dari database, bukan dari browser.
 */
final readonly class StartKaseraCustomPayment
{
    private const UNAVAILABLE = 'This payment method is not available right now. Please try again later.';

    public function __construct(
        private KaseraClient $kasera,
        private SyncKaseraCustomPayment $sync,
    ) {}

    /** @param array<string, mixed> $payment @return array{0: ?string, 1: ?string} [checkout_url, error] */
    public function handle(array $payment): array
    {
        if (! $this->kasera->isEnabled()) {
            return [null, self::UNAVAILABLE];
        }
        if (($payment['status'] ?? '') === 'paid') {
            return [null, 'This payment is already paid.'];
        }
        $amount = (int) ($payment['amount_idr'] ?? 0);
        if ($amount < 1000) {
            return [null, self::UNAVAILABLE];
        }

        try {
            // Tagihan Kasera yang masih berlaku dipakai ulang (refresh halaman tidak membuat tagihan baru).
            if ((string) ($payment['kasera_payment_request_id'] ?? '') !== '' && (string) ($payment['kasera_checkout_url'] ?? '') !== '') {
                $state = $this->sync->handle($payment);
                if ($state === 'paid') {
                    return [null, 'This payment is already paid.'];
                }
                if ($state === 'pending') {
                    return [(string) $payment['kasera_checkout_url'], null];
                }
            }

            $reference = (string) $payment['reference'];
            $customer = ['name' => $this->kasera->asciiName((string) ($payment['payer_name'] ?? ''))];
            if (! empty($payment['payer_email'])) {
                $customer['email'] = (string) $payment['payer_email'];
            }
            if (! empty($payment['payer_phone'])) {
                $customer['phone'] = $this->kasera->normalizePhoneE164((string) $payment['payer_phone']);
            }
            $description = (string) $payment['title'];
            $delivery = [];
            $deliveryDate = $this->kasera->deliveryDate($amount);
            if ($deliveryDate !== null) {
                $delivery = ['delivery_date' => $deliveryDate, 'delivery_terms_shown' => true];
                // Kasera meminta description minimal 10 karakter untuk pembayaran ini.
                if (mb_strlen($description) < 10) {
                    $description = 'Invoice '.$reference.' - '.$description;
                }
            }
            $response = $this->kasera->createTransaction($delivery + [
                'amount' => $amount,
                'description' => mb_substr($description, 0, 120),
                'external_id' => $reference,
                'merchant_ref' => $reference,
                'customer' => $customer,
                'return_url' => rtrim((string) config('passion.site_url'), '/').'/pay/'.rawurlencode($reference).'?kasera_verify=1',
                'expires_in_minutes' => 60 * 24,
                'checkout' => ['steps' => ['payment_method', 'payment']],
            ], 'custompay-'.$reference.'-'.time());

            $url = (string) ($response['checkout_url'] ?? '');
            if ($url === '') {
                return [null, 'Could not start this payment. Please try again.'];
            }
            DB::table('custom_payments')->where('id', $payment['id'])->update([
                'kasera_payment_request_id' => $response['id'] ?? null,
                'kasera_checkout_url' => $url,
                'payment_provider' => 'kasera_pay',
            ]);

            return [$url, null];
        } catch (Throwable $e) {
            Log::error('[kasera] custom payment '.($payment['reference'] ?? '?').' failed: '.$e->getMessage());

            return [null, $e instanceof RuntimeException ? $e->getMessage() : self::UNAVAILABLE];
        }
    }
}
