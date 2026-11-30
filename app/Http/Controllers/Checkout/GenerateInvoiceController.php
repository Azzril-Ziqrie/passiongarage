<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * /generate-invoice — di versi lama generate-invoice.php hanya pustaka (mendefinisikan generateInvoicePDF())
 * sehingga membuka URL-nya menghasilkan halaman kosong 200. Perilaku itu dipertahankan; pembuatan PDF
 * sekarang lewat App\Actions\Checkout\GenerateInvoicePdf. Sengaja TIDAK menerima ?order= supaya invoice
 * pelanggan tidak bisa diunduh siapa saja.
 */
final class GenerateInvoiceController extends Controller
{
    public function __invoke(): Response
    {
        return response('', 200);
    }
}
