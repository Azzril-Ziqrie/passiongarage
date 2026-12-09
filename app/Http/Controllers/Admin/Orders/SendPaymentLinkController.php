<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Actions\CustomPayments\FindCustomPayment;
use App\Services\MailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** POST /admin/payments/send-link: kirim link pembayaran ke email pembayar. */
final readonly class SendPaymentLinkController
{
    public function __construct(
        private FindCustomPayment $findCustomPayment,
        private MailService $mail,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $reference = trim((string) $request->input('reference', ''));
        $payment = $this->findCustomPayment->handle($reference);
        abort_if($payment === null, 404);

        $sent = $payment['status'] !== 'paid' && $this->mail->sendPaymentLinkEmail($payment, url('pay/'.$reference));
        if ($sent) {
            DB::table('custom_payments')->where('id', $payment['id'])->update(['link_sent_at' => DB::raw('NOW()')]);
        }

        return redirect(url('admin/payments').'?pay='.urlencode($reference))->with(
            'payment_notice',
            $sent ? 'Payment link sent to '.$payment['payer_email'].'.' : 'Could not send. Check that the payer email is filled in and the payment is not paid.'
        );
    }
}
