<?php

declare(strict_types=1);

namespace App\Actions\Storefront;

use App\Actions\Announcement\GetAnnouncementForDisplay;
use App\Actions\Catalog\FetchCategories;
use App\Actions\Catalog\FetchHeroSlides;
use App\Actions\Catalog\FetchProducts;
use App\Actions\HomeMedia\FetchHomeMedia;
use App\Actions\HomeMedia\GetCommunitySettings;
use App\Services\CurrencyService;
use App\Support\AnnouncementRules;
use App\Support\Brand;
use App\Support\HomeMediaRenderer;
use App\Support\MediaFiles;

/**
 * Data halaman depan (dulu bagian "request" + "data" di index.php + includes/home_data.php).
 * Filter kategori/pencarian menyembunyikan baris media dan Journal.
 */
final readonly class BuildHomePage
{
    // Banner hero = slideshow foto/video yang diatur dari admin (/admin/dashboard-hero).
    public const HERO_DEFAULT_VIDEO = 'assets/video/hero.mp4';
    public const HERO_INTERVAL      = 5000; // ms per gambar
    public const HERO_POSTER        = 'assets/images/hero/banner-1.jpg'; // og:image kalau tidak ada slide foto

    public function __construct(
        private FetchHeroSlides $fetchHeroSlides,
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
        $heroSlides = $this->fetchHeroSlides->handle();
        $heroPhotos = array_filter(array_column($heroSlides, 'image'), static fn (string $path): bool => ! MediaFiles::isVideo($path));
        $heroPoster = reset($heroPhotos) ?: self::HERO_POSTER;
        $rowTop    = $isFiltered ? [] : $this->fetchHomeMedia->handle('top');
        $rowBottom = $isFiltered ? [] : $this->fetchHomeMedia->handle('bottom');
        $captionId = HomeMediaRenderer::firstVideoId($rowTop, $rowBottom);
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
            'tickerAnnounce'  => $this->tickerAnnouncement(),
            'journal'         => $journal,
            'heroSlides'      => $heroSlides,
            'heroPoster'      => $heroPoster,
            'mediaTop'        => $this->mediaRenderer->render($rowTop, Brand::NAME, 'auto', $captionId),
            'mediaBottom'     => $this->mediaRenderer->render($rowBottom, Brand::NAME, 'low', $captionId),
            'jsonLd'          => [
                '@context'   => 'https://schema.org',
                '@type'      => 'Store',
                'name'       => Brand::NAME,
                'url'        => $origin,
                'image'      => $origin . '/' . ltrim($heroPoster, '/'),
                'priceRange' => '$$',
            ],
        ];
    }

    /** Bar bawah banner; mode berjalan mengulang pesan supaya layar selalu terisi penuh. */
    private function tickerAnnouncement(): ?array
    {
        $ticker = $this->getAnnouncement->handle(AnnouncementRules::TICKER_KEY);
        if ($ticker !== null && $ticker['animation'] === 'marquee') {
            $times = (int) ceil(AnnouncementRules::TICKER_MIN_ITEMS / count($ticker['messages']));
            $ticker['messages'] = array_merge(...array_fill(0, $times, $ticker['messages']));
        }

        return $ticker;
    }

    /** "new-arrivals" → "NEW ARRIVALS" (dulu slugToLabel() di index.php). */
    public static function slugToLabel(string $slug): string
    {
        return strtoupper(str_replace('-', ' ', $slug));
    }
}
