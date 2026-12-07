<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\Checkout\Results\PaymentStepResult;
use App\Http\Payloads\Checkout\UploadPaymentProofPayload;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Services\MailService;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Bukti transfer manual: simpan file ke public/uploads/payment-proofs, set payment_status = waiting_verification,
 * catat log status, kirim invoice email, lalu kembali ke beranda (?payment_uploaded=1&invoice_email=…&order=…).
 */
final readonly class StorePaymentProof
{
    private const ALLOWED_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
    private const DIRECTORY = 'uploads/payment-proofs';

    public function __construct(
        private MailService $mail,
    ) {}

    /** @param array<string, mixed> $order */
    public function handle(array $order, UploadPaymentProofPayload $payload): PaymentStepResult
    {
        $file = $payload->file;
        if ($file === null || !$file->isValid()) {
            return PaymentStepResult::error('Please upload payment proof.');
        }

        $mime = (string) $file->getMimeType();
        if (!isset(self::ALLOWED_MIME[$mime])) {
            return PaymentStepResult::error('Only JPG, PNG, or PDF files are allowed.');
        }

        $directory = public_path(self::DIRECTORY);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $filename = 'proof-' . $order['order_number'] . '-' . bin2hex(random_bytes(16)) . '.' . self::ALLOWED_MIME[$mime];
        $relativePath = self::DIRECTORY . '/' . $filename;

        try {
            $file->move($directory, $filename);
        } catch (Throwable) {
            return PaymentStepResult::error('Failed to save uploaded file.');
        }

        try {
            DB::transaction(static function () use ($order, $relativePath): void {
                DB::update(
                    "UPDATE orders SET payment_proof_path = ?, payment_status = 'waiting_verification', updated_at = NOW() WHERE id = ?",
                    [$relativePath, $order['id']]
                );
                OrderStatusLog::query()->insert([
                    'order_id' => $order['id'],
                    'status_type' => 'payment',
                    'status_value' => 'waiting_verification',
                    'notes' => 'Customer uploaded payment proof.',
                ]);
            });

            $updated = Order::query()->whereKey($order['id'])->first()?->getAttributes() ?? $order;
            // Upload ulang boleh, tapi email invoice cukup sekali (cegah dipakai membanjiri inbox).
            $emailSent = ($order['payment_status'] ?? '') === 'waiting_verification'
                || $this->mail->sendInvoiceEmail($updated);

            return PaymentStepResult::redirect(
                url('/') . '?payment_uploaded=1&invoice_email=' . ($emailSent ? 'sent' : 'failed')
                . '&order=' . urlencode((string) $order['order_number'])
            );
        } catch (Throwable $e) {
            report($e);

            return PaymentStepResult::error('Failed to process payment proof. Please try again.');
        }
    }
}
