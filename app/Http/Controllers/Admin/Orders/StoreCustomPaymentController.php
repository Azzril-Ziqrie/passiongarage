<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Actions\Admin\Orders\BuildPaymentsPage;
use App\Actions\Admin\Orders\CreateCustomPayment;
use App\Http\Requests\Admin\Orders\CreateCustomPaymentRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * POST /admin/payments: buat pembayaran baru lalu redirect ke ?pay=REFERENCE (PRG, supaya reload
 * tidak membuat dobel). Kalau isian salah, halaman dirender ulang dengan pesan & isian form.
 */
final readonly class StoreCustomPaymentController
{
    public function __construct(
        private CreateCustomPayment $createCustomPayment,
        private BuildPaymentsPage $buildPaymentsPage,
    ) {}

    public function __invoke(CreateCustomPaymentRequest $request): RedirectResponse|View
    {
        $payload = $request->payload();
        [$created, $problem] = $this->createCustomPayment->handle($payload);

        if ($created !== null) {
            return redirect(url('admin/payments') . '?pay=' . urlencode((string) $created['reference']));
        }

        return view('admin.orders.payments', $this->buildPaymentsPage->handle(
            reference: (string) $request->query('pay', ''),
            error: (string) $problem,
            form: $payload->toArray(),
        ));
    }
}