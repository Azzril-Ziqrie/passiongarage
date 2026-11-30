<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\FindOrderByNumber;
use App\Actions\Checkout\StorePaymentProof;
use App\Http\Controllers\Checkout\Concerns\RendersCheckoutPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\UploadPaymentProofRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** POST /checkout?order=… dengan file payment_proof: bukti transfer manual → beranda, atau halaman dengan pesan error. */
final class UploadPaymentProofController extends Controller
{
    use RendersCheckoutPage;

    public function __invoke(UploadPaymentProofRequest $request, FindOrderByNumber $findOrder, StorePaymentProof $storePaymentProof): RedirectResponse|View
    {
        $order = $findOrder->handle($this->payOrderNumber($request));
        if ($order === null) {
            return redirect(url('checkout'));
        }

        $result = $storePaymentProof->handle($order, $request->payload());
        if ($result->redirectTo !== null) {
            return redirect($result->redirectTo);
        }
        return $this->renderCheckoutPage($request, $order, payError: $result->error);
    }
}
