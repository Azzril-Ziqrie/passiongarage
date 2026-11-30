<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout\Concerns;

use App\Actions\Checkout\BuildCheckoutPage;
use App\Actions\Checkout\CheckoutMode;
use App\Actions\Checkout\CurrentCustomerId;
use App\Actions\Checkout\FindOrderByNumber;
use App\Actions\Checkout\LoadCheckoutItems;
use App\Actions\Checkout\SeedGuestCartFromQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Bagian bersama controller /checkout: cari order mode bayar, muat keranjang, dan render halaman. */
trait RendersCheckoutPage
{
    /** Nomor order mode bayar (?order=…), '' kalau mode form checkout. */
    protected function payOrderNumber(Request $request): string
    {
        $value = $request->query->all()['order'] ?? '';
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * Order mode bayar. null = bukan mode bayar; RedirectResponse = nomor order tidak dikenal (kembali ke /checkout).
     * @return array<string, mixed>|RedirectResponse|null
     */
    protected function resolvePayOrder(Request $request): array|RedirectResponse|null
    {
        $orderNumber = $this->payOrderNumber($request);
        if ($orderNumber === '') {
            return null;
        }
        $order = app(FindOrderByNumber::class)->handle($orderNumber);
        return $order ?? redirect(url('checkout'));
    }

    /** $_POST['checkout_mode'] ?? $_GET['mode'] ?? 'cart' */
    protected function checkoutMode(Request $request): CheckoutMode
    {
        $value = $request->request->all()['checkout_mode'] ?? ($request->query->all()['mode'] ?? 'cart');
        return CheckoutMode::fromInput(is_scalar($value) ? (string) $value : 'cart');
    }

    /**
     * Barang checkout; tamu di mode keranjang juga menerima tautan ?guest=1&product=&size_id=&qty=.
     * @return list<array<string, mixed>>
     */
    protected function loadCartItems(Request $request, CheckoutMode $mode): array
    {
        $userId = app(CurrentCustomerId::class)->handle();
        if ($userId === null && $mode === CheckoutMode::Cart) {
            $query = $request->query->all();
            app(SeedGuestCartFromQuery::class)->handle(
                is_scalar($query['guest'] ?? null) ? (string) $query['guest'] : '',
                is_scalar($query['product'] ?? null) ? (string) $query['product'] : '',
                is_scalar($query['size_id'] ?? null) ? (int) $query['size_id'] : 0,
                is_scalar($query['qty'] ?? null) ? (int) $query['qty'] : 1,
            );
        }
        return app(LoadCheckoutItems::class)->handle($mode, $userId);
    }

    /**
     * @param array<string, mixed>|null $payOrder
     * @param array<string, string>|null $submittedForm
     */
    protected function renderCheckoutPage(
        Request $request,
        ?array $payOrder,
        ?array $submittedForm = null,
        string $error = '',
        string $payError = '',
    ): View {
        $mode = $this->checkoutMode($request);
        $cartItems = $this->loadCartItems($request, $mode);

        return view('checkout.show', app(BuildCheckoutPage::class)->handle(
            $mode,
            $cartItems,
            $payOrder,
            $submittedForm,
            $error,
            $payError,
            $request->query->has('change'),
        ));
    }
}
