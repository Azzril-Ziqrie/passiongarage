<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\CatalogActionException;
use App\Actions\Admin\Catalog\TogglePromoCode;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use App\Http\Requests\Admin\Catalog\PromoCodeIdRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/promo-codes/toggle — tombol Enable / Disable. */
final readonly class TogglePromoCodeController
{
    public function __construct(
        private TogglePromoCode $togglePromoCode,
    ) {}

    public function __invoke(PromoCodeIdRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $redirect = redirect()->to(url()->previous());

        if ($payload->id <= 0) {
            return $redirect;
        }

        try {
            $this->togglePromoCode->handle($payload);
        } catch (CatalogActionException $e) {
            return $redirect->with(CatalogFormRequest::FLASH_ERROR, $e->getMessage());
        }

        return $redirect->with(CatalogFormRequest::FLASH_MESSAGE, 'Promo code status changed.');
    }
}
