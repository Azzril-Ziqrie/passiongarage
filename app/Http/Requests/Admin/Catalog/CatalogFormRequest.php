<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Dasar FormRequest halaman katalog admin.
 *
 * Halaman PHP lama hanya menampilkan SATU pesan error (kotak .alert / .notice), bukan daftar error per field.
 * Karena itu aturan bisnis ditulis sebagai rangkaian cek berurutan (seperti if/elseif lama) lewat checks();
 * cek pertama yang gagal menghasilkan pesan persis seperti versi lama, lalu pengguna dikembalikan ke halaman
 * sebelumnya dengan flash 'admin_error' (+ isian lama bila keepsInput()).
 */
abstract class CatalogFormRequest extends FormRequest
{
    public const FLASH_MESSAGE = 'admin_message';
    public const FLASH_ERROR = 'admin_error';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Cek bisnis berurutan. Tiap closure mengembalikan pesan error (string) atau null bila lolos.
     *
     * @return list<Closure(): ?string>
     */
    protected function checks(): array
    {
        return [];
    }

    /** Apakah isian form dikembalikan ke halaman (old()) saat gagal. */
    protected function keepsInput(): bool
    {
        return true;
    }

    /** URL tujuan saat validasi gagal; default halaman sebelumnya (URL lengkap termasuk query ?edit=…). */
    protected function failureRedirectUrl(): string
    {
        return url()->previous();
    }

    /** @return array<int, Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                foreach ($this->checks() as $check) {
                    $problem = $check();
                    if ($problem !== null) {
                        $validator->errors()->add('form', $problem);
                        return;
                    }
                }
            },
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $response = redirect()->to($this->failureRedirectUrl())
            ->with(self::FLASH_ERROR, (string) $validator->errors()->first());

        if ($this->keepsInput()) {
            $response->withInput($this->except(['_token']));
        }

        throw new HttpResponseException($response);
    }
}
