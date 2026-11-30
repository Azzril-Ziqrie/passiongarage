<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\FetchDiscountProducts;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/set-diskon — atur diskon per produk (dulu admin/set-diskon.php). ?product_id=ID&success=1 setelah simpan. */
final readonly class DiscountPageController
{
    public function __construct(
        private FetchDiscountProducts $fetchDiscountProducts,
    ) {}

    public function __invoke(Request $request): View
    {
        $selectedProductId = (int) $request->query('product_id', '0');

        return view('admin.catalog.discount', $this->fetchDiscountProducts->handle($selectedProductId) + [
            'selectedProductId' => $selectedProductId,
            'message' => $request->query('success') === '1' ? 'Discount updated successfully.' : '',
            'error' => (string) $request->session()->get(CatalogFormRequest::FLASH_ERROR, ''),
        ]);
    }
}
