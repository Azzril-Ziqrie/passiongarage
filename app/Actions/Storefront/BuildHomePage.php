<?php

declare(strict_types=1);

namespace App\Actions\Storefront;

use App\Actions\Announcement\GetAnnouncementForDisplay;
use App\Actions\Catalog\FetchCategories;
use App\Actions\Catalog\FetchProducts;
use App\Actions\HomeMedia\FetchHomeMedia;
use App\Actions\HomeMedia\GetCommunitySettings;
use App\Services\CurrencyService;
use App\Support\AnnouncementRules;
use App\Support\Brand;
use App\Support\HomeMediaRenderer;

/**
 * Data halaman depan (dulu bagian "request" + "data" di index.php + includes/home_data.php).
 * Filter kategori/pencarian menyembunyikan baris media dan Journal.
 */
final readonly class BuildHomePage
{
    // Banner hero = slideshow: video (sama dengan latar site lock) lalu gambar assets/images/hero/banner-N.jpg
    // (+ versi -960 untuk layar kecil). Gambar pertama dipakai juga untuk og:image.
    public const HERO_VIDEO        = 'assets/video/hero.mp4';
    public const HERO_VIDEO_MOBILE = 'assets/video/hero-mobile.mp4';
    public const HERO_SLIDES       = 5;
    public const HERO_INTERVAL     = 5000; // ms per gambar
    public const HERO_POSTER       = 'assets/images/hero/banner-1.jpg';

    public function __construct(
        private FetchCategories $fetchCategories,
        private FetchProducts $fetchProducts,
        private FetchHomeMedia $fetchHomeMedia,
        private GetCommunitySettings $getCommunitySettings,
        private GetAnnouncementForDisplay $getAnnouncement,
        private HomeMediaRenderer $mediaRenderer,
        private CurrencyService $currency,
    ) {}

    /** @return array<string, mixed> data untuk view storefront.home */
    public function handle(string $search, string $category, bool $paymentUploaded, string $orderUploaded, bool $notFound): array
    {
        $isFiltered = $search !== '' || $category !== '';

        $products  = $this->fetchProducts->handle($search, $category);
        $rowBottom = $isFiltered ? [] : $this->fetchHomeMedia->handle('bottom');
        $captionId = HomeMediaRenderer::firstVideoId([], $rowBottom);
        $journal   = $isFiltered ? [] : $this->fetchHomeMedia->handle(HomeMediaRenderer::JOURNAL_PLACEMENT);

        $community  = $isFiltered ? [] : $this->fetchHomeMedia->handle(HomeMediaRenderer::COMMUNITY_PLACEMENT);
        $settings   = $this->getCommunitySettings->handle();
        // Tanpa item Community, produk tidak dipecah.
        $splitAt    = $community ? $settings['products_before'] : count($products);

        $origin = Brand::URL;

        return [
            'search'          => $search,
            'category'        => $category,
            'isFiltered'      => $isFiltered,
            'paymentUploaded' => $paymentUploaded,
            'orderUploaded'   => $orderUploaded,
            'notFound'        => $notFound,
            'categories'      => $this->fetchCategories->handle(),
            'products'        => $products,
            'productsBefore'  => array_slice($products, 0, $splitAt),
            'productsAfter'   => array_slice($products, $splitAt),
            'community'       => $community,
            'communityAnnounce' => $isFiltered ? null : $this->getAnnouncement->handle(AnnouncementRules::COMMUNITY_KEY),
            'communityTitle'  => $settings['title'],
            'gate'            => $this->currency->gateModel(),
            'announce'        => $this->getAnnouncement->handle(),
            'journal'         => $journal,
            'mediaBottom'     => $this->mediaRenderer->render($rowBottom, Brand::NAME, 'low', $captionId),
            'jsonLd'          => [
                '@context'   => 'https://schema.org',
                '@type'      => 'Store',
                'name'       => Brand::NAME,
                'url'        => $origin,
                'image'      => $origin . '/' . ltrim(self::HERO_POSTER, '/'),
                'priceRange' => '$$',
            ],
        ];
    }

    /** "new-arrivals" → "NEW ARRIVALS" (dulu slugToLabel() di index.php). */
    public static function slugToLabel(string $slug): string
    {
        return strtoupper(str_replace('-', ' ', $slug));
    }
}
