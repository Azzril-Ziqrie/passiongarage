<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use App\Actions\CustomPayments\FindCustomPayment;
use App\Http\Payloads\Admin\Orders\CaptureCustomPaymentPayload;
use App\Services\PayPalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Capture pembayaran PayPal untuk pembayaran manual (dulu admin/payment-capture.php).
 * Hanya order PayPal yang dibuat untuk pembayaran ini, berstatus COMPLETED, reference & nominal USD
 * cocok yang ditandai lunas.
 */
final readonly class CaptureCustomPaymentPayPalOrder
{
    private const COMPLETED = 'COMPLETED';

    public function __construct(
        private FindCustomPayment $findCustomPayment,
        private PayPalService $payPal,
    ) {}

    /**
     * @return array{0: int, 1: array<string, string>} [HTTP status, body JSON]
     */
    public function handle(CaptureCustomPaymentPayload $payload): array
    {
        try {
            if ($payload->reference === '' || $payload->paypalOrderId === '') {
                return $this->error(422, 'Reference and PayPal order ID are required.');
            }

            $payment = $this->findCustomPayment->handle($payload->reference);
            if ($payment === null) {
                return $this->error(404, 'Payment not found.');
            }
            if ($payment['status'] === 'paid') {
                return [200, ['status' => self::COMPLETED, 'message' => 'Already paid.']];
            }

            // Hanya order PayPal yang memang dibuat untuk pembayaran ini.
            if ((string) $payment['paypal_order_id'] !== $payload->paypalOrderId) {
                return $this->error(422, 'PayPal order does not belong to this payment.');
            }

            $result = $this->payPal->client()->getOrdersController()
                ->captureOrder(['id' => $payload->paypalOrderId, 'prefer' => 'return=representation'])
                ->getResult();
            $unit = ($result->getPurchaseUnits() ?? [])[0] ?? null;
            $capture = $unit && $unit->getPayments() ? (($unit->getPayments()->getCaptures() ?? [])[0] ?? null) : null;
            $amount = $capture ? $capture->getAmount() : null;

            $problem = match (true) {
                strtoupper((string) $result->getStatus()) !== self::COMPLETED
                    || !$capture
                    || strtoupper((string) $capture->getStatus()) !== self::COMPLETED => 'PayPal payment is not completed.',
                (string) ($unit ? $unit->getReferenceId() : '') !== (string) $payment['reference'] => 'PayPal transaction does not belong to this payment.',
                !$amount
                    || strtoupper((string) $amount->getCurrencyCode()) !== 'USD'
                    || number_format((float) $amount->getValue(), 2, '.', '') !== number_format((float) $payment['amount_usd'], 2, '.', '')
                    => 'PayPal amount does not match this payment.',
                default => null,
            };
            if ($problem !== null) {
                Log::error('CUSTOM PAYMENT CAPTURE REJECTED ' . $payload->reference . ': ' . $problem);

                return $this->error(422, $problem);
            }

            DB::table('custom_payments')
                ->where('id', $payment['id'])
                ->where('status', '<>', 'paid')
                ->update([
                    'status' => 'paid',
                    'paypal_capture_id' => $capture->getId(),
                    'paid_at' => DB::raw('NOW()'),
                ]);

            return [200, ['status' => self::COMPLETED, 'message' => 'Payment captured successfully.']];
        } catch (Throwable $e) {
            Log::error('CUSTOM PAYMENT CAPTURE ERROR: ' . $e->getMessage());

            return $this->error(500, 'Failed to capture PayPal payment.');
        }
    }

    /** @return array{0: int, 1: array<string, string>} */
    private function error(int $status, string $message): array
    {
        return [$status, ['status' => 'ERROR', 'error' => $message]];
    }
}