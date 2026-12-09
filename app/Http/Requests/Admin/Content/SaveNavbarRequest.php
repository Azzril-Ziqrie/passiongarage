<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\NavbarSectionsPayload;
use Illuminate\Foundation\Http\FormRequest;

/** POST /admin/dashboard-navbar — simpan nama dan status navbar semua kategori. */
final class SaveNavbarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'array'],
            'name.*' => ['nullable', 'string', 'max:255'],
            'nav' => ['nullable', 'array'],
            'nav.*' => ['integer'],
            'bar' => ['nullable', 'array'],
            'bar.*' => ['integer'],
            'order' => ['nullable', 'array'],
            'order.*' => ['nullable', 'integer', 'min:0', 'max:99999'],
        ];
    }

    public function payload(): NavbarSectionsPayload
    {
        $names = [];
        foreach ((array) $this->input('name', []) as $id => $name) {
            $names[(int) $id] = trim((string) $name);
        }

        $orders = [];
        foreach ((array) $this->input('order', []) as $id => $order) {
            $orders[(int) $id] = (int) $order;
        }

        return new NavbarSectionsPayload(
            names: $names,
            navIds: array_values(array_map('intval', array_keys((array) $this->input('nav', [])))),
            barIds: array_values(array_map('intval', array_keys((array) $this->input('bar', [])))),
            orders: $orders,
        );
    }
}
