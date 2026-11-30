<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\CatalogActionException;
use App\Actions\Admin\Catalog\DeleteProduct;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use App\Http\Requests\Admin\Catalog\DeleteProductRequest;
use Illuminate\Http\RedirectResponse;

/**
 * POST /admin/dashboard-product/delete — hapus produk.
 * Versi lama memakai link GET dashboard-product.php?delete=ID; kini form POST ber-CSRF dengan tampilan sama.
 */
final readonly class DeleteProductController
{
    public function __construct(
        private DeleteProduct $deleteProduct,
    ) {}

    public function __invoke(DeleteProductRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $redirect = redirect()->to(url('admin/dashboard-product'));

        if ($payload->productId <= 0) {
            return $redirect;
        }

        try {
            $this->deleteProduct->handle($payload);
        } catch (CatalogActionException $e) {
            return $redirect->with(CatalogFormRequest::FLASH_ERROR, $e->getMessage());
        }

        return $redirect->with(CatalogFormRequest::FLASH_MESSAGE, 'Product deleted successfully.');
    }
}
