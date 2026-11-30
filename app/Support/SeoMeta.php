<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Meta SEO bersama untuk layout storefront. (dulu siteCanonicalUrl() & siteStructuredData() di includes/layout.php)
 */
final readonly class SeoMeta
{
    /** URL kanonik halaman ini: path tanpa query ("/", "/shop"); halaman dengan query penting memberi 'canonical' sendiri. */
    public function canonicalUrl(string $origin): string
    {
        $path = (string) parse_url(request()->getRequestUri(), PHP_URL_PATH);
        $path = (string) preg_replace('#/index(\.php)?$#', '/', $path);
        $path = (string) preg_replace('#\.php$#', '', $path);

        return $origin.($path === '' ? '/' : $path);
    }

    /** Data terstruktur (JSON-LD) untuk mesin pencari & AI: Organization + WebSite di semua halaman, plus $extra dari halaman. */
    public function structuredData(string $origin, array $extra = []): array
    {
        $sameAs = array_values(array_filter([Brand::INSTAGRAM]));
        $org = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $origin.'/#organization',
            'name' => Brand::NAME,
            'url' => $origin.'/',
            'logo' => $origin.'/'.ltrim(Brand::LOGO, '/'),
            'slogan' => Brand::TAGLINE,
            'foundingDate' => Brand::EST,
            'email' => Brand::EMAIL,
            'sameAs' => $sameAs,
        ];
        $site = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $origin.'/#website',
            'url' => $origin.'/',
            'name' => Brand::NAME,
            'publisher' => ['@id' => $origin.'/#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $origin.'/shop?search={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];

        return array_merge([$org, $site], $extra);
    }
}
