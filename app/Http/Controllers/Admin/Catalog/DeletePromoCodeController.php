<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\CatalogActionException;
use App\Actions\Admin\Catalog\DeletePromoCode;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use App\Http\Requests\Admin\Catalog\PromoCodeIdRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/promo-codes/delete — tombol Delete. */
final readonly class DeletePromoCodeController
{
    public function __construct(
        private DeletePromoCode $deletePromoCode,
    ) {}

    public function __invoke(PromoCodeIdRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $redirect = redirect()->to(url()->previous());

        if ($payload->id <= 0) {
            return $redirect;
        }

        try {
            $this->deletePromoCode->handle($payload);
        } catch (CatalogActionException $e) {
            return $redirect->with(CatalogFormRequest::FLASH_ERROR, $e->getMessage());
        }

        return $redirect->with(CatalogFormRequest::FLASH_MESSAGE, 'Promo code deleted.');
    }
}
