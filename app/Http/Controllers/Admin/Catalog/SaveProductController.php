<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\CatalogActionException;
use App\Actions\Admin\Catalog\SaveProduct;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use App\Http\Requests\Admin\Catalog\SaveProductRequest;
use Illuminate\Http\RedirectResponse;

/**
 * POST /admin/dashboard-product — simpan produk.
 * Gagal → kembali ke form (isian dipertahankan). Produk baru → form kosong + pesan sukses.
 * Edit → dialihkan ke ?edit=ID (tanpa pesan, sama seperti versi lama).
 */
final readonly class SaveProductController
{
    public function __construct(
        private SaveProduct $saveProduct,
    ) {}

    public function __invoke(SaveProductRequest $request): RedirectResponse
    {
        $payload = $request->payload();

        try {
            $productId = $this->saveProduct->handle($payload);
        } catch (CatalogActionException $e) {
            return redirect()->to(url()->previous())
                ->withInput($request->except(['_token']))
                ->with(CatalogFormRequest::FLASH_ERROR, $e->getMessage());
        }

        if ($payload->isUpdate()) {
            return redirect()->to(url('admin/dashboard-product') . '?edit=' . $productId);
        }

        return redirect()->to(url('admin/dashboard-product'))
            ->with(CatalogFormRequest::FLASH_MESSAGE, 'Product created successfully.');
    }
}
