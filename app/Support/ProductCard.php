<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Satu kartu produk (grid beranda & shop). (dulu renderProductCard() di includes/layout.php)
 * HTML-nya sama dengan versi lama; link produk sekarang tanpa .php (/product?slug=…).
 */
final readonly class ProductCard
{
    public function __construct(
        private Pricing $pricing,
    ) {}

    public function render(array|object $product): string
    {
        $product = dd_row($product);
        $price = $this->pricing->priceView($product);
        $name = (string) $product['name'];
        $link = url('product').'?slug='.urlencode((string) $product['slug']);

        $soldOut = isset($product['is_in_stock']) && (int) $product['is_in_stock'] !== 1;

        $badges = '';
        if ($soldOut) {
            $badges .= '<span class="product-badge product-badge--soldout">Sold out</span>';
        } elseif (! empty($product['is_new'])) {
            $badges .= '<span class="product-badge">New</span>';
        }
        if ($price['hasDiscount'] && ! $soldOut) {
            $badges .= '<span class="product-badge product-badge--sale">−'.$price['discountPct'].'%</span>';
        }

        $html = '<a class="product-card'.($soldOut ? ' is-sold-out' : '').'" href="'.esc($link).'"><div class="product-tile">';
        $html .= $badges !== '' ? '<div class="product-badges">'.$badges.'</div>' : '';
        $thumbnail = (string) ($product['thumbnail'] ?? '') ?: asset('assets/images/placeholder.png');
        $html .= '<img src="'.esc(CardImage::for($thumbnail)).'" alt="'.esc($name).'" loading="lazy" decoding="async">';
        if (! empty($product['hover_image'])) {
            // Foto hover tidak pernah terlihat di layar sentuh: di sana diganti gambar 1px supaya tidak diunduh.
            $html .= '<picture><source media="(hover: none)" srcset="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7">'
                .'<img class="alt" src="'.esc(CardImage::for((string) $product['hover_image'])).'" alt="" loading="lazy" decoding="async"></picture>';
        }
        $html .= '</div><div class="product-info"><div class="product-name">'.esc($name).'</div><div class="product-price">';
        if ($price['hasDiscount'] && ! $soldOut) {
            $html .= '<span class="was">'.esc(ddFormatDisplay($price['original'])).'</span>';
        }
        $html .= '<span class="now">'.esc(ddFormatDisplay($price['final'])).'</span></div></div></a>';

        return $html;
    }
}
