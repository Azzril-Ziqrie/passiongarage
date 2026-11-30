<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use App\Actions\CustomPayments\FindCustomPayment;
use App\Http\Payloads\Admin\Orders\CreateCustomPaymentOrderPayload;
use App\Services\PayPalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PaypalServerSdkLib\Models\AmountWithBreakdown;
use PaypalServerSdkLib\Models\CheckoutPaymentIntent;
use PaypalServerSdkLib\Models\OrderRequest;
use PaypalServerSdkLib\Models\PurchaseUnitRequest;
use Throwable;

/**
 * Buat order PayPal untuk pembayaran manual (dulu admin/payment-create-order.php).
 * Nominal selalu dari database (USD), bukan dari browser.
 */
final readonly class CreateCustomPaymentPayPalOrder
{
    private const DESCRIPTION_MAX = 120;

    public function __construct(
        private FindCustomPayment $findCustomPayment,
        private PayPalService $payPal,
    ) {}

    /**
     * @return array{0: int, 1: array<string, string>} [HTTP status, body JSON]
     */
    public function handle(CreateCustomPaymentOrderPayload $payload): array
    {
        try {
            $payment = $this->findCustomPayment->handle($payload->reference);
            if ($payment === null) {
                return [404, ['error' => 'Payment not found.']];
            }
            if ($payment['status'] === 'paid') {
                return [409, ['error' => 'This payment is already paid.']];
            }

            $amount = new AmountWithBreakdown('USD', number_format((float) $payment['amount_usd'], 2, '.', ''));
            $unit = new PurchaseUnitRequest($amount);
            $unit->setReferenceId((string) $payment['reference']);
            $unit->setDescription(mb_substr((string) $payment['title'], 0, self::DESCRIPTION_MAX));

            $request = new OrderRequest(CheckoutPaymentIntent::CAPTURE, [$unit]);
            $order = $this->payPal->client()->getOrdersController()->createOrder(['body' => $request])->getResult();

            DB::table('custom_payments')->where('id', $payment['id'])->update(['paypal_order_id' => $order->getId()]);

            return [200, ['id' => $order->getId()]];
        } catch (Throwable $e) {
            Log::error('CUSTOM PAYMENT CREATE ERROR: ' . $e->getMessage());

            return [500, ['error' => 'Failed to create PayPal order.']];
        }
    }
}