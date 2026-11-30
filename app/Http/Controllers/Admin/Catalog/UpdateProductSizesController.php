<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\CatalogActionException;
use App\Actions\Admin\Catalog\UpdateProductSizes;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use App\Http\Requests\Admin\Catalog\UpdateProductSizesRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-size — simpan stok & status ukuran produk terpilih. */
final readonly class UpdateProductSizesController
{
    public function __construct(
        private UpdateProductSizes $updateProductSizes,
    ) {}

    public function __invoke(UpdateProductSizesRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $redirect = redirect()->to(url('admin/dashboard-size') . '?product_id=' . $payload->productId);

        try {
            $this->updateProductSizes->handle($payload);
        } catch (CatalogActionException $e) {
            return $redirect->with(CatalogFormRequest::FLASH_ERROR, $e->getMessage());
        }

        return $redirect->with(CatalogFormRequest::FLASH_MESSAGE, 'Product sizes and stock updated successfully.');
    }
}
