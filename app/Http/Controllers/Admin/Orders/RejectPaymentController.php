<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Actions\Admin\Orders\RejectOrderPayment;
use App\Http\Requests\Admin\Orders\RejectPaymentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

/** POST /admin/reject-payment (dulu admin/reject-payment.php). */
final readonly class RejectPaymentController
{
    public function __construct(
        private RejectOrderPayment $rejectOrderPayment,
    ) {}

    public function __invoke(RejectPaymentRequest $request): RedirectResponse|Response
    {
        $payload = $request->payload();
        if ($payload->orderId <= 0) {
            return response('Invalid order id.');
        }

        try {
            $this->rejectOrderPayment->handle($payload);
        } catch (Throwable $e) {
            Log::error('[admin] reject payment failed: ' . $e->getMessage());

            return response('Could not reject this payment. Please try again; details are in the server log.', 500);
        }

        return redirect(url('admin/order-detail') . '?id=' . $payload->orderId . '&success=rejected');
    }
}