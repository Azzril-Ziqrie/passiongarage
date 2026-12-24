<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\Checkout\Results\WebhookResult;
use App\Actions\CustomPayments\MarkCustomPaymentPaid;
use App\Actions\Orders\MarkOrderPaid;
use App\Services\KaseraClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Webhook Kasera Pay (dulu kasera-webhook.php). Alur sama persis:
 *  1. catat raw body ke log debug; body kosong → 400
 *  2. verifikasi signature (Kasera-Signature-V1, fallback Kasera-Signature lama); secret kosong → 500 (fail closed)
 *  3. event uji dari dashboard Kasera (tanpa nomor order / mengandung "test") → 200
 *  4. dibayar → tandai LUNAS (idempotent) + kirim invoice; kedaluwarsa → payment_status 'expired' bila masih pending.
 *
 * Log debug ditulis ke storage/logs/webhook_debug.log (dulu webhook_debug.log di web root).
 */
final readonly class HandleKaseraWebhook
{
    private const PROVIDER = 'kasera_pay';
    private const PAID_EVENTS = ['payment.paid', 'payment.success', 'transaction.paid', 'transaction.completed', 'paid'];
    private const EXPIRED_EVENTS = ['payment.expired', 'transaction.expired', 'expired'];

    public function __construct(
        private KaseraClient $kasera,
        private MarkOrderPaid $markOrderPaid,
        private MarkCustomPaymentPaid $markCustomPaymentPaid,
    ) {}

    public function handle(string $rawBody, string $signatureV1, string $signatureLegacy): WebhookResult
    {
        // Simpan payload ke log untuk inspeksi format JSON asli dari Kasera Pay
        $this->debugLog($rawBody);

        if ($rawBody === '') {
            return WebhookResult::text(400, 'Empty Payload');
        }

        // Tanpa secret yang terkonfigurasi, signature tidak mungkin diverifikasi: tolak (fail closed).
        $secret = $this->kasera->webhookSecret();
        if ($secret === '') {
            Log::error('[kasera-webhook] KASERA_WEBHOOK_SECRET is not configured');
            return WebhookResult::text(500, 'Webhook is not configured');
        }

        $isValid = match (true) {
            $signatureV1 !== '' => $this->kasera->verifyWebhookSignatureV1($rawBody, $signatureV1, $secret),
            $signatureLegacy !== '' => $this->kasera->verifyWebhookSignatureLegacy($rawBody, $signatureLegacy, $secret),
            default => false,
        };
        if (!$isValid) {
            $this->debugLog('Signature Invalid!');
            return WebhookResult::text(400, 'Invalid Signature Verification');
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            return WebhookResult::text(400, 'Invalid JSON');
        }

        $event = $payload['event'] ?? $payload['type'] ?? '';
        $data = $payload['data'] ?? $payload;
        $orderNumber = $data['external_id'] ?? $data['merchant_ref'] ?? '';

        // Event tes dari tombol Dashboard Kasera (tidak ada nomor order di database)
        if (empty($orderNumber) || str_contains(strtolower((string) $orderNumber), 'test')) {
            return WebhookResult::json(200, ['status' => 'success', 'message' => 'Test event received successfully']);
        }

        try {
            $txStatus = strtolower((string) ($data['status'] ?? ''));
            $isPaid = in_array($event, self::PAID_EVENTS, true) || $this->kasera->isPaidStatus($txStatus);
            $isExpired = in_array($event, self::EXPIRED_EVENTS, true) || $txStatus === 'expired';

            // ID transaksi: dokumentasi Kasera memakai data.payment_request_id (data.id dibiarkan sebagai cadangan).
            $requestId = (string) ($data['payment_request_id'] ?? $data['id'] ?? '');

            // Link pembayaran (invoice Paxel): external_id berawalan PAY-, bukan nomor order.
            if (str_starts_with((string) $orderNumber, 'PAY-')) {
                if ($isPaid) {
                    $this->markCustomPaymentPaid->handle((string) $orderNumber, self::PROVIDER);
                }

                return WebhookResult::json(200, ['status' => 'success', 'message' => 'Webhook processed']);
            }

            if ($isPaid) {
                $orderId = (int) DB::table('orders')->where('order_number', $orderNumber)->value('id');
                if ($orderId > 0) {
                    // Idempotent: webhook yang dikirim ulang tidak memproses order yang sudah lunas lagi.
                    $paid = $this->markOrderPaid->handle($orderId, self::PROVIDER, $requestId, 'Payment confirmed via Kasera Webhook');
                    if (!$paid['already_paid']) {
                        $this->kasera->sendInvoiceSafe($orderId);
                    }
                }
            } elseif ($isExpired) {
                DB::update(
                    "UPDATE orders SET payment_status = 'expired', updated_at = NOW() WHERE order_number = ? AND payment_status = 'pending'
                     AND (? = '' OR kasera_payment_request_id = ?)",
                    // Transaksi lama yang kedaluwarsa tidak boleh mematikan transaksi yang lebih baru.
                    [$orderNumber, $requestId, $requestId]
                );
            }

            return WebhookResult::json(200, ['status' => 'success', 'message' => 'Webhook processed']);
        } catch (Throwable $e) {
            $this->debugLog('DB Error: ' . $e->getMessage());
            return WebhookResult::text(500, 'Internal Server Error');
        }
    }

    private function debugLog(string $line): void
    {
        @file_put_contents(storage_path('logs/webhook_debug.log'), date('[Y-m-d H:i:s] ') . $line . PHP_EOL, FILE_APPEND);
    }
}
