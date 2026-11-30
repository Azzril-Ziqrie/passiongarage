<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Actions\Shop\BuildShopPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /shop (dulu shop.php): daftar produk dengan filter pencarian, kategori, dan urutan. */
final readonly class IndexController
{
    public function __construct(
        private BuildShopPage $buildShopPage,
    ) {}

    public function __invoke(Request $request): View
    {
        $data = $this->buildShopPage->handle(
            search: trim($this->queryString($request, 'search')),
            category: trim($this->queryString($request, 'category')),
            sort: $this->queryString($request, 'sort', BuildShopPage::SORT_FEATURED),
        );

        return view('shop.index', $data);
    }

    private function queryString(Request $request, string $key, string $default = ''): string
    {
        $value = $request->query($key, $default);
        return is_scalar($value) ? (string) $value : $default;
    }
}
