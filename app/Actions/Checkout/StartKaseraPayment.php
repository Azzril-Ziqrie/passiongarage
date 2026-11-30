<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\Checkout\Results\PaymentStepResult;
use App\Http\Payloads\Checkout\StartKaseraPaymentPayload;
use App\Services\KaseraClient;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Mulai pembayaran Kasera untuk order: QRIS / Virtual Account ditampilkan di halaman checkout kita sendiri
 * (redirect kembali ke /checkout?order=…), "checkout" (e-wallet dll.) diarahkan ke checkout_url Kasera.
 */
final readonly class StartKaseraPayment
{
    private const UNAVAILABLE = 'This payment method is not available right now. Please choose another method.';

    public function __construct(
        private KaseraClient $kasera,
    ) {}

    /** @param array<string, mixed> $order */
    public function handle(array $order, StartKaseraPaymentPayload $payload): PaymentStepResult
    {
        $method = $payload->method;

        if (!$this->kasera->isEnabled()) {
            return PaymentStepResult::error(self::UNAVAILABLE);
        }
        if (!isset($this->kasera->paymentMethods()[$method]) && $payload->isDirect()) {
            return PaymentStepResult::error('Invalid payment method.');
        }

        try {
            $response = $this->kasera->ensureTransactionForOrder($order, $payload->isDirect() ? $method : null);
            if ($payload->isDirect()) {
                // QRIS / VA tampil di halaman kita sendiri, bukan di checkout_url Kasera.
                return PaymentStepResult::redirect(url('checkout') . '?order=' . urlencode((string) $order['order_number']));
            }
            if (!empty($response['checkout_url'])) {
                return PaymentStepResult::redirect((string) $response['checkout_url']);
            }
            return PaymentStepResult::error('Could not start this payment. Please try again.');
        } catch (Throwable $e) {
            Log::error('[kasera] ' . $method . ' failed for order ' . $order['order_number'] . ': ' . $e->getMessage());
            return PaymentStepResult::error($e instanceof RuntimeException ? $e->getMessage() : self::UNAVAILABLE);
        }
    }
}
