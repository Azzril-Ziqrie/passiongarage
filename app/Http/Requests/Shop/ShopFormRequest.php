<?php

declare(strict_types=1);

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Basis FormRequest area Shop.
 *
 * Endpoint lama memvalidasi sendiri dengan pesan & status HTTP khusus (JSON {success|ok, message}
 * atau pesan di halaman), jadi rules() di sini sengaja tidak pernah gagal; validasi bisnisnya ada di Action.
 * Helper di bawah meniru cast (int)/(string) dari $_POST versi lama.
 */
abstract class ShopFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [];
    }

    protected function postedString(string $key, string $default = ''): string
    {
        $value = $this->request->all()[$key] ?? $default;
        return is_scalar($value) ? (string) $value : $default;
    }

    protected function postedInt(string $key, int $default = 0): int
    {
        $value = $this->request->all()[$key] ?? $default;
        return is_scalar($value) ? (int) $value : $default;
    }
}
