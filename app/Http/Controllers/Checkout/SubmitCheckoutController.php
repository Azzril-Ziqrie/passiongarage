<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\BuildCheckoutPage;
use App\Http\Controllers\Checkout\Concerns\RendersCheckoutPage;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * POST /checkout (dan /checkout.php — JS lama mem-POST ke "checkout.php?order=…").
 *
 * Satu URL melayani beberapa aksi, dipilih dari field POST dengan urutan yang sama seperti checkout.php lama:
 *   ?order=… (mode bayar): save_payer → status → [belum lunas] kasera_method / payment_proof
 *   ajax_update_qty → ajax_remove_item → ajax_apply_promo → (tanpa ?order) submit form checkout
 * Tiap aksi ditangani controller invokable-nya sendiri (FormRequest + Action).
 */
final class SubmitCheckoutController extends Controller
{
    use RendersCheckoutPage;

    public function __invoke(Request $request): Response
    {
        $payOrder = $this->resolvePayOrder($request);
        if ($payOrder instanceof RedirectResponse) {
            return $payOrder;
        }

        $target = $this->target($request, $payOrder);
        if ($target === null) {
            return response($this->renderCheckoutPage($request, $payOrder)->render());
        }

        $response = app()->call([app($target), '__invoke']);
        return $response instanceof Response ? $response : response($response);
    }

    /**
     * Controller yang menangani POST ini, atau null = render ulang halaman (mode bayar tanpa aksi).
     * @param array<string, mixed>|null $payOrder
     * @return class-string|null
     */
    private function target(Request $request, ?array $payOrder): ?string
    {
        $posted = $request->request;

        if ($payOrder !== null) {
            if ($posted->has('save_payer')) {
                return SavePayerController::class;
            }
            if ($request->query->has('status')) {
                return ShowCheckoutController::class;
            }
            if (strtolower((string) $payOrder['payment_status']) !== 'paid') {
                if ($posted->has('kasera_method')) {
                    return StartKaseraPaymentController::class;
                }
                if (BuildCheckoutPage::MANUAL_TRANSFER_ENABLED && $request->files->has('payment_proof')) {
                    return UploadPaymentProofController::class;
                }
            }
        }

        return match (true) {
            $posted->has('ajax_update_qty') => UpdateCheckoutQuantityController::class,
            $posted->has('ajax_remove_item') => RemoveCheckoutItemController::class,
            $posted->has('ajax_apply_promo') => ApplyPromoController::class,
            $payOrder === null => PlaceOrderController::class,
            default => null,
        };
    }
}
