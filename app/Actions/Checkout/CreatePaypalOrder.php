<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\Checkout\Results\JsonResult;
use App\Http\Payloads\Checkout\CreatePaypalOrderPayload;
use App\Services\PayPalService;
use Illuminate\Support\Facades\Log;
use PaypalServerSdkLib\Models\AmountWithBreakdown;
use PaypalServerSdkLib\Models\CheckoutPaymentIntent;
use PaypalServerSdkLib\Models\OrderRequest;
use PaypalServerSdkLib\Models\PurchaseUnitRequest;
use Throwable;

/**
 * Buat order PayPal (intent CAPTURE) untuk order kita. Nominal selalu dari database, bukan dari browser; selalu USD.
 * (dulu paypal-create-order.php) JSON: {id, orderID, status} atau {error} dengan status HTTP 404/409/422/500.
 */
final readonly class CreatePaypalOrder
{
    public function __construct(
        private FindOrderByNumber $findOrder,
        private PayPalService $paypal,
    ) {}

    public function handle(CreatePaypalOrderPayload $payload): JsonResult
    {
        try {
            if ($payload->orderNumber === '') {
                return JsonResult::make(422, ['error' => 'Order number is required.']);
            }

            $order = $this->findOrder->handle($payload->orderNumber);
            if ($order === null) {
                return JsonResult::make(404, ['error' => 'Order not found.']);
            }
            if (strtolower((string) $order['payment_status']) === 'paid') {
                return JsonResult::make(409, ['error' => 'Order is already paid.']);
            }
            if ((float) $order['grand_total'] <= 0) {
                return JsonResult::make(422, ['error' => 'Invalid grand total.']);
            }

            $charge = $this->paypal->charge($order);
            $purchaseUnit = new PurchaseUnitRequest(new AmountWithBreakdown($charge['currency'], $charge['value']));
            $purchaseUnit->setReferenceId((string) $order['order_number']);
            $purchaseUnit->setDescription('Order ' . $order['order_number']);

            $orderRequest = new OrderRequest(CheckoutPaymentIntent::CAPTURE, [$purchaseUnit]);
            $paypalOrder = $this->paypal->client()->getOrdersController()->createOrder(['body' => $orderRequest])->getResult();

            return JsonResult::make(200, [
                'id' => $paypalOrder->getId(),
                'orderID' => $paypalOrder->getId(),
                'status' => $paypalOrder->getStatus(),
            ]);
        } catch (Throwable $e) {
            Log::error('PAYPAL CREATE ERROR: ' . $e->getMessage());
            return JsonResult::make(500, ['error' => 'Failed to create PayPal order.']);
        }
    }
}
