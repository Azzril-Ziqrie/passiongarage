<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Actions\Shop\PrepareBuyNow;
use App\Http\Requests\Shop\BuyNowRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * POST /buy-now(.php): siapkan checkout satu produk. AJAX (X-Requested-With) → JSON, selain itu redirect.
 * Selain POST: AJAX → 405 JSON, biasa → beranda.
 */
final readonly class BuyNowController
{
    public function __construct(
        private PrepareBuyNow $prepareBuyNow,
    ) {}

    public function __invoke(BuyNowRequest $request): JsonResponse|RedirectResponse
    {
        $isAjax = $request->isAjaxCall();

        if (!$request->isMethod('POST')) {
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => 'Invalid request method.'], 405);
            }
            return redirect(url(PrepareBuyNow::HOME_REDIRECT));
        }

        $result = $this->prepareBuyNow->handle($request->payload());

        if ($isAjax) {
            return response()->json($result->jsonBody(), $result->status);
        }
        return redirect(url($result->redirect));
    }
}
