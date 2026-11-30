<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Actions\Admin\Orders\ApproveOrderPayment;
use App\Http\Requests\Admin\Orders\ApprovePaymentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

/** POST /admin/approve-payment (dulu admin/approve-payment.php). */
final readonly class ApprovePaymentController
{
    public function __construct(
        private ApproveOrderPayment $approveOrderPayment,
    ) {}

    public function __invoke(ApprovePaymentRequest $request): RedirectResponse|Response
    {
        $payload = $request->payload();
        if ($payload->orderId <= 0) {
            return response('Invalid order id.');
        }

        try {
            $outcome = $this->approveOrderPayment->handle($payload);
        } catch (Throwable $e) {
            Log::error('[admin] approve payment failed: ' . $e->getMessage());

            return response('Could not approve this payment: ' . e($e->getMessage()), 500);
        }

        return redirect(url('admin/order-detail') . '?id=' . $outcome['order_id']
            . '&success=' . $outcome['result']
            . '&email=' . ($outcome['email_sent'] ? 'sent' : 'failed'));
    }
}