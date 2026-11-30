<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Actions\Shop\AddToCart;
use App\Http\Requests\Shop\AddToCartRequest;
use Illuminate\Http\JsonResponse;

/** POST /add-to-cart(.php) — dipanggil halaman produk lewat fetch(). Selain POST → 405 JSON. */
final readonly class AddToCartController
{
    public function __construct(
        private AddToCart $addToCart,
    ) {}

    public function __invoke(AddToCartRequest $request): JsonResponse
    {
        if (!$request->isMethod('POST')) {
            return response()->json(['success' => false, 'message' => 'Method not allowed.'], 405);
        }

        $result = $this->addToCart->handle($request->payload());

        return response()->json($result->body, $result->status);
    }
}
