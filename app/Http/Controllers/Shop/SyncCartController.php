<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Actions\Shop\SyncGuestCart;
use App\Http\Requests\Shop\SyncCartRequest;
use Illuminate\Http\JsonResponse;

/** POST /sync-cart(.php) — site.js mengirim cart_data (JSON) sebelum ke checkout. Respons {success: bool}. */
final readonly class SyncCartController
{
    public function __construct(
        private SyncGuestCart $syncGuestCart,
    ) {}

    public function __invoke(SyncCartRequest $request): JsonResponse
    {
        return response()->json(['success' => $this->syncGuestCart->handle($request->payload())]);
    }
}
