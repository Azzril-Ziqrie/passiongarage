<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Actions\Shop\BuildProductPage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** GET /product?slug=… (dulu product.php). Slug kosong / produk tidak aktif → 404 "Product not found.". */
final readonly class ProductController
{
    private const NOT_FOUND_TEXT = 'Product not found.';

    public function __construct(
        private BuildProductPage $buildProductPage,
    ) {}

    public function __invoke(Request $request): Response
    {
        $slugValue = $request->query('slug', '');
        $slug = is_scalar($slugValue) ? trim((string) $slugValue) : '';
        if ($slug === '') {
            return response(self::NOT_FOUND_TEXT, 404);
        }

        $data = $this->buildProductPage->handle($slug);
        if ($data === null) {
            return response(self::NOT_FOUND_TEXT, 404);
        }

        return response()->view('shop.product', $data);
    }
}
