<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Actions\Admin\Orders\HandleSendResi;
use App\Http\Payloads\Admin\Orders\SendResiPayload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/send-resi?search=…&order=… (dulu admin/send-resi.php, tampilan awal & pencarian). */
final readonly class ShowSendResiController
{
    public function __construct(
        private HandleSendResi $handleSendResi,
    ) {}

    public function __invoke(Request $request): View
    {
        $payload = new SendResiPayload(
            search: trim((string) $request->query('search', '')),
            selectedOrder: trim((string) $request->query('order', '')),
            trackingNumber: '',
            customCourier: '',
            customService: '',
            sendTracking: false,
        );

        return view('admin.orders.send-resi', $this->handleSendResi->handle($payload));
    }
}