<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\PollPaymentStatus;
use App\Http\Controllers\Checkout\Concerns\RendersCheckoutPage;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * GET /checkout — form checkout (?mode=buy_now untuk "Buy now"), atau halaman pembayaran (?order=…).
 * ?order=…&status=1[&sync=1] → JSON status pembayaran (polling QRIS/VA).
 */
final class ShowCheckoutController extends Controller
{
    use RendersCheckoutPage;

    public function __invoke(Request $request, PollPaymentStatus $pollPaymentStatus): View|JsonResponse|RedirectResponse
    {
        $payOrder = $this->resolvePayOrder($request);
        if ($payOrder instanceof RedirectResponse) {
            return $payOrder;
        }

        if ($payOrder !== null && $request->query->has('status')) {
            return response()->json(
                $pollPaymentStatus->handle($payOrder, $request->query->has('sync')),
                200,
                ['Content-Type' => 'application/json; charset=utf-8'],
            );
        }

        return $this->renderCheckoutPage($request, $payOrder);
    }
}
