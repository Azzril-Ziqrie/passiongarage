<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\FreeShipping\SaveFreeShippingSettings;
use App\Http\Requests\Admin\Content\SaveFreeShippingRequest;
use Illuminate\Http\RedirectResponse;
use Throwable;

/** POST /admin/dashboard-free-shipping — simpan gratis ongkir (aktif, cakupan, minimum order USD). */
final class SaveFreeShippingController
{
    public function __construct(
        private readonly SaveFreeShippingSettings $saveSettings,
    ) {}

    public function __invoke(SaveFreeShippingRequest $request): RedirectResponse
    {
        $payload = $request->payload();
        $page = redirect(url('admin/dashboard-free-shipping'));

        try {
            $this->saveSettings->handle($payload->enabled, $payload->scope, $payload->minSubtotal);
        } catch (Throwable $e) {
            return $page->with('error', $e->getMessage());
        }

        return $page->with('message', 'Free shipping saved.');
    }
}
