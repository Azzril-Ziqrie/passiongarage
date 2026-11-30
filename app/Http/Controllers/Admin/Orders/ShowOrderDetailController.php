<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Actions\Admin\Orders\FetchOrderDetail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** GET /admin/order-detail?id=ID (dulu admin/order-detail.php). */
final readonly class ShowOrderDetailController
{
    public function __construct(
        private FetchOrderDetail $fetchOrderDetail,
    ) {}

    public function __invoke(Request $request): View|Response
    {
        $orderId = (int) $request->query('id', 0);
        if ($orderId <= 0) {
            return response('Invalid order id.');
        }

        $detail = $this->fetchOrderDetail->handle($orderId);
        if ($detail === null) {
            return response('Order not found.');
        }

        return view('admin.orders.order-detail', $detail + [
            'success' => trim((string) $request->query('success', '')),
            'emailResult' => trim((string) $request->query('email', '')),
        ]);
    }
}