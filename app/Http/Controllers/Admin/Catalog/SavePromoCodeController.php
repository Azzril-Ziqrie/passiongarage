<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\CatalogActionException;
use App\Actions\Admin\Catalog\SavePromoCode;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use App\Http\Requests\Admin\Catalog\SavePromoCodeRequest;
use Illuminate\Http\RedirectResponse;

/** POST /admin/promo-codes — form "New promo code" / "Edit promo code". Kembali ke halaman asal (termasuk ?edit=ID). */
final readonly class SavePromoCodeController
{
    public function __construct(
        private SavePromoCode $savePromoCode,
    ) {}

    public function __invoke(SavePromoCodeRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $redirect = redirect()->to(url()->previous());

        try {
            $this->savePromoCode->handle($payload);
        } catch (CatalogActionException $e) {
            return $redirect
                ->withInput($request->except(['_token']))
                ->with(CatalogFormRequest::FLASH_ERROR, $e->getMessage());
        }

        return $redirect->with(
            CatalogFormRequest::FLASH_MESSAGE,
            $payload->id > 0 ? 'Promo code updated.' : 'Promo code created.',
        );
    }
}
