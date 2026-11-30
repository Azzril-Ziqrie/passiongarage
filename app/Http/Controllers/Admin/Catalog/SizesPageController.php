<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\EnsureDefaultSizes;
use App\Actions\Admin\Catalog\FetchSizeManagerData;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/dashboard-size — kelola stok per ukuran & master ukuran (dulu admin/dashboard-size.php). ?product_id=ID memilih produk. */
final readonly class SizesPageController
{
    public function __construct(
        private EnsureDefaultSizes $ensureDefaultSizes,
        private FetchSizeManagerData $fetchSizeManagerData,
    ) {}

    public function __invoke(Request $request): View
    {
        $this->ensureDefaultSizes->handle();

        $selectedProductId = (int) $request->query('product_id', '0');

        return view('admin.catalog.sizes', $this->fetchSizeManagerData->handle($selectedProductId) + [
            'selectedProductId' => $selectedProductId,
            'message' => (string) $request->session()->get(CatalogFormRequest::FLASH_MESSAGE, ''),
            'error' => (string) $request->session()->get(CatalogFormRequest::FLASH_ERROR, ''),
        ]);
    }
}
