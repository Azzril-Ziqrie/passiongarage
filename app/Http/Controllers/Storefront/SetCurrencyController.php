<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\SetDisplayCurrency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * GET /set-currency?to=XXX → simpan pilihan lalu kembali ke halaman asal (hanya kalau satu domain),
 * tanpa ?choose_currency supaya pop-up tidak terbuka lagi.
 */
final readonly class SetCurrencyController
{
    public function __construct(
        private SetDisplayCurrency $setDisplayCurrency,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $this->setDisplayCurrency->handle((string) $request->query('to', 'USD'));

        return redirect()->to($this->backUrl($request));
    }

    private function backUrl(Request $request): string
    {
        $back = url('/');
        $ref  = (string) $request->headers->get('referer', '');
        if ($ref !== '' && (parse_url($ref, PHP_URL_HOST) ?? '') === (string) $request->headers->get('host', '')) {
            $back = (string) preg_replace('/([?&])choose_currency(=[^&#]*)?(&|$)/', '$1', $ref);
            $back = rtrim($back, '?&');
        }

        return $back;
    }
}
