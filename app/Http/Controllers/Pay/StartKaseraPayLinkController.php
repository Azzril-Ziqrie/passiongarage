<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pay;

use App\Actions\CustomPayments\FindCustomPayment;
use App\Actions\CustomPayments\StartKaseraCustomPayment;
use App\Support\ShippingCarriers;
use Illuminate\Http\RedirectResponse;

/** POST /pay/{reference}/kasera: mulai pembayaran Paxel (IDR) lalu arahkan ke halaman Kasera. */
final readonly class StartKaseraPayLinkController
{
    public function __construct(
        private FindCustomPayment $findCustomPayment,
        private StartKaseraCustomPayment $start,
    ) {}

    public function __invoke(string $reference): RedirectResponse
    {
        $payment = $this->findCustomPayment->handle($reference);
        abort_if($payment === null || ! ShippingCarriers::isLocal($payment['shipping_method']), 404);

        [$url, $error] = $this->start->handle($payment);

        return $url !== null
            ? redirect()->away($url)
            : redirect('pay/'.rawurlencode($reference))->with('pay_error', (string) $error);
    }
}
