<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Product;
use App\Services\CurrencyService;

/** Daftar produk (urut nama) untuk halaman Set Discount, plus produk terpilih dengan nilai siap tampil. */
final readonly class FetchDiscountProducts
{
    private const COLUMNS = [
        'id', 'name', 'slug', 'price_idr', 'price_usd',
        'discount_percent', 'discount_start_at', 'discount_end_at', 'is_discount_active',
    ];

    public function __construct(
        private CurrencyService $currency,
    ) {}

    /**
     * @return array{products: list<array<string, mixed>>, selectedProduct: array<string, mixed>|null}
     */
    public function handle(int $selectedProductId): array
    {
        $products = [];
        foreach (Product::query()->toBase()->select(self::COLUMNS)->orderBy('name')->get() as $row) {
            $products[] = (array) $row;
        }

        $selectedProduct = null;
        foreach ($products as $product) {
            if ((int) $product['id'] === $selectedProductId) {
                $selectedProduct = $this->present($product);
                break;
            }
        }

        return ['products' => $products, 'selectedProduct' => $selectedProduct];
    }

    /**
     * @param array<string, mixed> $product
     * @return array<string, mixed>
     */
    private function present(array $product): array
    {
        return $product + [
            'price_label' => ddFormatMoney($this->currency->productBasePrice($product)),
            'discount_label' => $product['discount_percent'] !== null
                ? number_format((float) $product['discount_percent'], 2) . '%'
                : 'No discount',
            'discount_start_local' => $this->dateTimeLocal($product['discount_start_at']),
            'discount_end_local' => $this->dateTimeLocal($product['discount_end_at']),
        ];
    }

    private function dateTimeLocal(mixed $value): string
    {
        return !empty($value) ? date('Y-m-d\TH:i', (int) strtotime((string) $value)) : '';
    }
}
