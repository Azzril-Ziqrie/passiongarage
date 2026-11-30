<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\FetchSortableProducts;
use Illuminate\Contracts\View\View;

/** GET /admin/admin_products — atur urutan produk dengan drag & drop (dulu admin/admin_products.php). */
final readonly class ProductSortPageController
{
    public function __construct(
        private FetchSortableProducts $fetchSortableProducts,
    ) {}

    public function __invoke(): View
    {
        return view('admin.catalog.product-sort', [
            'products' => $this->fetchSortableProducts->handle(),
        ]);
    }
}
