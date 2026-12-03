<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Support\CategoryTree;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Produk aktif, difilter pencarian dan/atau slug kategori. (dulu fetchInStockProducts() di includes/catalog.php)
 *
 * Deteksi skema lama (catalogSchema(): tabel kategori vs kolom teks, stok di products vs product_sizes)
 * sudah tidak perlu: skema dijamin migrasi → kategori lewat categories.category_id, stok dari product_sizes,
 * kolom sort_order & is_new ada.
 *
 * $hideSoldOut=false menyertakan produk stok 0 (kolom is_in_stock tetap diisi) — dipakai halaman Shop.
 * Hasil: array baris asosiatif (id, name, slug, price_idr, price_usd, discount_*, is_discount_active,
 * thumbnail, hover_image, is_new, category_name, category_slug, is_in_stock).
 */
final readonly class FetchProducts
{
    /** Panjang maksimum kata kunci pencarian (dulu SEARCH_MAX_LENGTH). */
    public const SEARCH_MAX_LENGTH = 100;

    /** Slug kategori yang juga memuat produk bertanda is_new. */
    public const NEW_CATEGORY_SLUG = 'new';

    private const STOCK_SELECT = '(IFNULL((SELECT SUM(stock) FROM product_sizes WHERE product_id = p.id AND is_active = 1), 0) > 0) AS is_in_stock';

    // Foto kedua (hover): gambar galeri pertama yang berbeda dari thumbnail.
    private const HOVER_SELECT = '(SELECT pi.image_path FROM product_images pi
             WHERE pi.product_id = p.id AND pi.image_path <> p.thumbnail
             ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS hover_image';

    /** @return array<int, array<string, mixed>> */
    public function handle(string $search = '', string $category = '', bool $hideSoldOut = true): array
    {
        $sql = 'SELECT p.id, p.name, p.slug, p.price_idr, p.price_usd,
                       p.discount_percent, p.discount_start_at, p.discount_end_at, p.is_discount_active,
                       p.thumbnail, '.self::HOVER_SELECT.', p.is_new,
                       c.name AS category_name, c.slug AS category_slug, '.self::STOCK_SELECT.'
                  FROM products p
                  LEFT JOIN categories c ON p.category_id = c.id
                 WHERE p.is_active = 1';

        $params = [];
        if ($search !== '') {
            $clauses = [];
            foreach (['p.name', 'p.slug', 'c.name', 'c.slug'] as $i => $column) {
                $clauses[] = "$column LIKE :search$i";
                $params["search$i"] = '%'.$search.'%';
            }
            $sql .= ' AND ('.implode(' OR ', $clauses).')';
        }

        if ($category !== '') {
            // Kategori "new" juga memuat produk bertanda baru (is_new) di kategori lain.
            $includeNew = strtolower($category) === self::NEW_CATEGORY_SLUG;
            // Section / sub kategori juga memuat produk di semua kategori di bawahnya.
            $in = [];
            foreach ($this->slugsWithDescendants($category) as $i => $slug) {
                $in[] = ":category$i";
                $params["category$i"] = $slug;
            }
            $match = 'c.slug IN ('.implode(', ', $in).')';
            $sql .= $includeNew ? " AND ($match OR p.is_new = 1)" : " AND $match";
        }

        $sql .= ' ORDER BY p.sort_order ASC, p.id DESC';

        try {
            $rows = array_map(static fn (object $row): array => (array) $row, DB::select($sql, $params));
        } catch (Throwable $e) {
            Log::error('[catalog] Product query failed: '.$e->getMessage());

            return [];
        }

        if (! $hideSoldOut) {
            return $rows;
        }

        return array_values(array_filter($rows, static fn (array $p): bool => (int) ($p['is_in_stock'] ?? 1) === 1));
    }

    /** @return list<string> */
    private function slugsWithDescendants(string $slug): array
    {
        $categories = (new FetchCategories)->handle();
        foreach ($categories as $c) {
            if (strcasecmp((string) $c['slug'], $slug) === 0) {
                return [$slug, ...array_column(CategoryTree::descendants($categories, (int) $c['id']), 'slug')];
            }
        }

        return [$slug];
    }
}
