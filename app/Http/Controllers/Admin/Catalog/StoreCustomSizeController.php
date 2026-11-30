<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\CatalogActionException;
use App\Actions\Admin\Catalog\CreateCustomSize;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use App\Http\Requests\Admin\Catalog\StoreCustomSizeRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/dashboard-size/custom-size — tambah ukuran ke master sizes. */
final readonly class StoreCustomSizeController
{
    public function __construct(
        private CreateCustomSize $createCustomSize,
    ) {}

    public function __invoke(StoreCustomSizeRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $redirect = redirect()->to(
            url('admin/dashboard-size')
            . ($payload->selectedProductId > 0 ? '?product_id=' . $payload->selectedProductId : ''),
        );

        try {
            $this->createCustomSize->handle($payload);
        } catch (CatalogActionException $e) {
            return $redirect->with(CatalogFormRequest::FLASH_ERROR, $e->getMessage());
        }

        return $redirect->with(
            CatalogFormRequest::FLASH_MESSAGE,
            "Custom size '{$payload->name}' has been added to Master Sizes.",
        );
    }
}
