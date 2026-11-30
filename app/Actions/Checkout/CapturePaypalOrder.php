<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\Checkout\Results\JsonResult;
use App\Actions\Orders\MarkOrderPaid;
use App\Http\Payloads\Checkout\CapturePaypalOrderPayload;
use App\Services\MailService;
use App\Services\PayPalService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Capture pembayaran PayPal yang sudah disetujui pembeli, validasi terhadap order kita, tandai order LUNAS
 * (kurangi stok, log status) dan kirim invoice email. (dulu paypal-capture-order.php)
 * JSON: {status: COMPLETED, message, invoiceMail} atau {status: ERROR, error}.
 */
final readonly class CapturePaypalOrder
{
    private const PROVIDER = 'paypal';

    public function __construct(
        private FindOrderByNumber $findOrder,
        private PayPalService $paypal,
        private MarkOrderPaid $markOrderPaid,
        private MailService $mail,
    ) {}

    public function handle(CapturePaypalOrderPayload $payload): JsonResult
    {
        try {
            if ($payload->orderNumber === '' || $payload->paypalOrderId === '') {
                return JsonResult::make(422, ['status' => 'ERROR', 'error' => 'Order number and PayPal order ID are required.']);
            }

            $order = $this->findOrder->handle($payload->orderNumber);
            if ($order === null) {
                return JsonResult::make(404, ['status' => 'ERROR', 'error' => 'Order not found.']);
            }
            if (strtolower((string) $order['payment_status']) === 'paid') {
                return JsonResult::make(200, ['status' => 'COMPLETED', 'message' => 'Order already paid.']);
            }

            $result = $this->paypal->client()->getOrdersController()->captureOrder([
                'id' => $payload->paypalOrderId,
                'prefer' => 'return=representation',
            ])->getResult();

            $unit = ($result->getPurchaseUnits() ?? [])[0] ?? null;
            $capture = $unit && $unit->getPayments() ? (($unit->getPayments()->getCaptures() ?? [])[0] ?? null) : null;
            $amount = $capture ? $capture->getAmount() : null;

            // Jangan percaya begitu saja: pastikan transaksi ini memang untuk order ini dan nominalnya pas.
            $problem = $this->paypal->validateCapture(
                $order,
                $result->getStatus(),
                $unit ? $unit->getReferenceId() : null,
                $capture ? $capture->getStatus() : null,
                $amount ? $amount->getValue() : null,
                $amount ? $amount->getCurrencyCode() : null,
            );
            if ($problem !== null) {
                Log::error('PAYPAL CAPTURE REJECTED order ' . $payload->orderNumber . ': ' . $problem . ' (PayPal order ' . $payload->paypalOrderId . ')');
                return JsonResult::make(422, ['status' => 'ERROR', 'error' => $problem]);
            }

            $captureId = $capture->getId() ?: $payload->paypalOrderId;
            $paid = $this->markOrderPaid->handle(
                (int) $order['id'],
                self::PROVIDER,
                $captureId,
                'Paid via PayPal. PayPal Order ID: ' . $payload->paypalOrderId . ', Capture ID: ' . $captureId,
            );

            $emailSent = false;
            if (!$paid['already_paid']) {
                $refreshed = $this->findOrder->handle((string) $order['order_number']);
                $emailSent = $this->mail->sendInvoiceEmail($refreshed ?? $order);
            }

            return JsonResult::make(200, [
                'status' => 'COMPLETED',
                'message' => 'Payment captured successfully.',
                'invoiceMail' => $emailSent ? 'sent' : 'failed',
            ]);
        } catch (Throwable $e) {
            Log::error('PAYPAL CAPTURE ERROR: ' . $e->getMessage());
            return JsonResult::make(500, ['status' => 'ERROR', 'error' => 'Failed to capture PayPal payment.']);
        }
    }
}
