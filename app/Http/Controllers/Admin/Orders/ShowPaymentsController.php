<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Actions\Admin\Orders\BuildPaymentsPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/payments[?pay=REFERENCE] (dulu admin/payments.php). */
final readonly class ShowPaymentsController
{
    public function __construct(
        private BuildPaymentsPage $buildPaymentsPage,
    ) {}

    public function __invoke(Request $request): View
    {
        return view('admin.orders.payments', $this->buildPaymentsPage->handle((string) $request->query('pay', '')));
    }
}