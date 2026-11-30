<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\UpdateProductSortOrder;
use App\Http\Requests\Admin\Catalog\UpdateProductSortRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/** POST /admin/update_sort — dipanggil fetch() dari halaman admin_products. */
final readonly class UpdateProductSortController
{
    public function __construct(
        private UpdateProductSortOrder $updateProductSortOrder,
    ) {}

    public function __invoke(UpdateProductSortRequest $request): JsonResponse
    {
        try {
            $this->updateProductSortOrder->handle($request->payload());
        } catch (Throwable $e) {
            Log::error('[admin] save product order failed: ' . $e->getMessage());

            return response()->json(['success' => false, 'message' => 'Could not save the new order.'], 500);
        }

        return response()->json(['success' => true]);
    }
}
