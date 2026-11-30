<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\SaveProductDiscount;
use App\Http\Requests\Admin\Catalog\SaveDiscountRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/set-diskon — simpan diskon lalu kembali ke ?product_id=ID&success=1. */
final readonly class SaveDiscountController
{
    public function __construct(
        private SaveProductDiscount $saveProductDiscount,
    ) {}

    public function __invoke(SaveDiscountRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $this->saveProductDiscount->handle($payload);

        return redirect()->to(url('admin/set-diskon') . '?product_id=' . $payload->productId . '&success=1');
    }
}
