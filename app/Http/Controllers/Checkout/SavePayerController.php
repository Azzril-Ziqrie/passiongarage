<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\FindOrderByNumber;
use App\Actions\Checkout\SavePayerDetails;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\SavePayerRequest;
use Illuminate\Http\JsonResponse;

/** POST /checkout?order=… dengan save_payer=1 (AJAX): simpan detail pembayar opsional → {ok} / {ok:false, error}. */
final class SavePayerController extends Controller
{
    public function __invoke(SavePayerRequest $request, FindOrderByNumber $findOrder, SavePayerDetails $savePayerDetails): JsonResponse
    {
        $order = $findOrder->handle(trim((string) $request->query('order', '')));
        $result = $order === null
            ? ['ok' => false, 'error' => 'Order not found.']
            : $savePayerDetails->handle((int) $order['id'], $request->payload());

        return response()->json($result, 200, ['Content-Type' => 'application/json; charset=utf-8']);
    }
}
