<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Actions\Admin\Orders\HandleSendResi;
use App\Http\Requests\Admin\Orders\SendResiRequest;
use Illuminate\Contracts\View\View;

/**
 * POST /admin/send-resi: pilih order, "Refresh Preview", atau "Send Email" (send_tracking).
 * Halaman langsung dirender ulang dengan hasilnya, sama seperti versi lama.
 */
final readonly class SubmitSendResiController
{
    public function __construct(
        private HandleSendResi $handleSendResi,
    ) {}

    public function __invoke(SendResiRequest $request): View
    {
        return view('admin.orders.send-resi', $this->handleSendResi->handle($request->payload()));
    }
}