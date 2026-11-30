<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Actions\Admin\Orders\BuildOrderSheet;
use App\Actions\Admin\Orders\ListAdminOrders;
use App\Actions\Admin\Orders\OrderPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * GET /admin/dashboard-orders (dulu admin/dashboard-orders.php).
 * ?status=… memfilter daftar; ?fragment=ID mengembalikan HTML lembar detail untuk panel samping.
 */
final readonly class ShowOrdersDashboardController
{
    public function __construct(
        private ListAdminOrders $listOrders,
        private BuildOrderSheet $buildSheet,
    ) {}

    public function __invoke(Request $request): View|Response
    {
        if ($request->query->has('fragment')) {
            return $this->fragment((int) $request->query('fragment'));
        }

        $data = $this->listOrders->handle((string) $request->query('status', ''));

        return view('admin.orders.dashboard-orders', $data + ['filters' => OrderPresenter::FILTERS]);
    }

    private function fragment(int $id): Response
    {
        $sheet = $this->buildSheet->handle($id);
        if ($sheet === null) {
            return response('Order not found.', 404)->header('Cache-Control', 'no-store');
        }

        return response(view('admin.orders.partials.order-sheet', $sheet)->render())
            ->header('Cache-Control', 'no-store');
    }
}