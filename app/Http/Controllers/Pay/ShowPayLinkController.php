<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pay;

use App\Actions\CustomPayments\FindCustomPayment;
use App\Actions\CustomPayments\SyncKaseraCustomPayment;
use App\Services\KaseraClient;
use App\Support\ShippingCarriers;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /pay/{reference}: invoice + tombol bayar untuk customer (tanpa login). DHL → PayPal (USD), Paxel → Kasera (IDR). */
final readonly class ShowPayLinkController
{
    public function __construct(
        private FindCustomPayment $findCustomPayment,
        private SyncKaseraCustomPayment $syncKasera,
        private KaseraClient $kasera,
    ) {}

    public function __invoke(Request $request, string $reference): View
    {
        $payment = $this->findCustomPayment->handle($reference);
        abort_if($payment === null, 404);

        $expired = false;
        // Kembali dari Kasera: cek langsung supaya status tidak menunggu webhook.
        if (ShippingCarriers::isLocal($payment['shipping_method']) && $payment['status'] !== 'paid' && $request->boolean('kasera_verify')) {
            $state = $this->syncKasera->handle($payment);
            $expired = $state === 'expired';
            if ($state === 'paid') {
                $payment = $this->findCustomPayment->handle($reference) ?? $payment;
            }
        }

        return view('pay.show', [
            'payment' => $payment,
            'expired' => $expired,
            'deliveryDate' => $this->kasera->deliveryDate((int) ($payment['amount_idr'] ?? 0)),
            'error' => (string) $request->session()->get('pay_error', ''),
        ]);
    }
}
