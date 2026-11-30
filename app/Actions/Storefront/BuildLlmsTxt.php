<?php

declare(strict_types=1);

namespace App\Actions\Storefront;

use App\Support\Brand;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Isi /llms.txt (dulu llms.php): ringkasan brand untuk mesin jawaban AI (GEO).
 */
final readonly class BuildLlmsTxt
{
    private const PRODUCT_LIMIT = 100;

    public function handle(): string
    {
        $origin = Brand::URL;

        $text = '# ' . Brand::NAME . " (PassionGarage)\n\n";
        $text .= '> ' . Brand::TAGLINE . ' ' . Brand::NAME . ' is a vintage fashion store founded in ' . Brand::EST
            . ' in Yogyakarta, Indonesia. It sells vintage clothing from leading brands, follows current trends, and ships to thousands of customers in Indonesia and abroad. Prices are listed in USD and do not include taxes.' . "\n\n";

        $text .= "## About\n";
        foreach (Brand::aboutCopy() as $line) {
            $text .= $line . "\n\n";
        }

        $text .= "## Key pages\n";
        $text .= "- [Shop]({$origin}/shop): all current products\n";
        $text .= "- [Lookbook]({$origin}/lookbook): collections and photography\n";
        $text .= "- [About]({$origin}/about): brand story\n";
        $text .= "- [FAQ]({$origin}/faq): taxes, contact, product care\n";
        $text .= "- [Shipping]({$origin}/shipping): delivery information\n";
        $text .= "- [Contact]({$origin}/contact): " . Brand::EMAIL . "\n\n";

        try {
            $products = DB::table('products')
                ->select(['name', 'slug'])
                ->where('is_active', 1)
                ->orderBy('id')
                ->limit(self::PRODUCT_LIMIT)
                ->get();
        } catch (Throwable) {
            $products = collect();
        }
        if ($products->isNotEmpty()) {
            $text .= "## Products\n";
            foreach ($products as $product) {
                $text .= '- [' . $product->name . "]({$origin}/product?slug=" . rawurlencode((string) $product->slug) . ")\n";
            }
            $text .= "\n";
        }

        return $text . "## Social\n- Instagram: " . Brand::INSTAGRAM . "\n";
    }
}
