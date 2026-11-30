<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Catalog;

use App\Actions\Admin\Catalog\FetchPromoCodes;
use App\Http\Requests\Admin\Catalog\CatalogFormRequest;
use App\Support\PromoRules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/promo-codes — kelola kode promo checkout (dulu admin/promo-codes.php). ?edit=ID membuka form edit. */
final readonly class PromoCodesPageController
{
    /** Isian awal form kode promo baru. */
    private const NEW_FORM = [
        'id' => 0, 'code' => '', 'description' => '', 'type' => PromoRules::TYPE_PERCENT, 'value' => '10',
        'max_discount' => '', 'min_subtotal' => '0', 'starts_at' => '', 'ends_at' => '', 'usage_limit' => '',
        'is_active' => 1,
    ];

    public function __construct(
        private FetchPromoCodes $fetchPromoCodes,
    ) {}

    public function __invoke(Request $request): View
    {
        $session = $request->session();
        $promos = $this->fetchPromoCodes->handle();
        $error = (string) $session->get(CatalogFormRequest::FLASH_ERROR, '');

        $editId = (int) $request->query('edit', '0');
        $form = self::NEW_FORM;
        foreach ($promos as $promo) {
            if ((int) $promo['id'] === $editId) {
                $form = array_intersect_key($promo, self::NEW_FORM) + self::NEW_FORM;
            }
        }

        // Setelah gagal simpan, tampilkan kembali isian pengguna.
        if ($error !== '' && $session->hasOldInput()) {
            $old = (array) $session->getOldInput();
            $form = array_merge($form, array_intersect_key($old, $form));
            $form['is_active'] = array_key_exists('is_active', $old) ? 1 : 0;
            $form['id'] = (int) ($old['id'] ?? 0);
        }

        $form['starts_at_local'] = $this->dateTimeLocal($form['starts_at']);
        $form['ends_at_local'] = $this->dateTimeLocal($form['ends_at']);

        return view('admin.catalog.promo-codes', [
            'promos' => $promos,
            'form' => $form,
            'types' => PromoRules::TYPES,
            'message' => (string) $session->get(CatalogFormRequest::FLASH_MESSAGE, ''),
            'error' => $error,
        ]);
    }

    private function dateTimeLocal(mixed $value): string
    {
        return !empty($value) ? date('Y-m-d\TH:i', (int) strtotime((string) $value)) : '';
    }
}
