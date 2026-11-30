<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\Catalog\FetchProducts;
use App\Actions\Orders\HandleKaseraReturn;
use App\Actions\Storefront\BuildHomePage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * GET / (dulu index.php): hero, Journal, bar kategori, grid produk (dengan filter ?category / ?search),
 * tile kategori, baris media bawah, pop-up mata uang, pop-up "invoice terkirim" (?payment_uploaded=1),
 * toast "halaman tidak ada" (?notfound=1) dan verifikasi pembayaran Kasera (?kasera_verify=1).
 */
final readonly class HomeController
{
    public function __construct(
        private HandleKaseraReturn $handleKaseraReturn,
        private BuildHomePage $buildHomePage,
    ) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        // Link "Currency" di menu membuka lagi pop-up pilih currency.
        if ($request->query->has('choose_currency')) {
            $request->session()->forget('currency_prompt_done');
        }

        $redirect = $this->handleKaseraReturn->handle($request->query());
        if ($redirect !== null) {
            return $redirect;
        }

        $search   = mb_substr(trim(self::queryString($request, 'search')), 0, FetchProducts::SEARCH_MAX_LENGTH);
        $category = trim(self::queryString($request, 'category'));

        return view('storefront.home', $this->buildHomePage->handle(
            search: $search,
            category: $category,
            paymentUploaded: self::queryString($request, 'payment_uploaded') === '1',
            orderUploaded: trim(self::queryString($request, 'order')),
            notFound: $request->query->has('notfound'),
        ));
    }

    private static function queryString(Request $request, string $key): string
    {
        $value = $request->query($key, '');

        return is_string($value) ? $value : '';
    }
}
