<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use App\Services\AdminAuth;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Dasar request JSON tombol PayPal di /admin/payments. Route-nya dikecualikan dari CSRF Laravel;
 * sebagai gantinya header X-CSRF-Token dicocokkan dengan token admin lama (session admin_csrf),
 * dan kalau salah dibalas 403 JSON seperti versi lama.
 */
abstract class AdminJsonRequest extends FormRequest
{
    public function authorize(): bool
    {
        $token = (string) $this->header('X-CSRF-Token', '');

        return hash_equals(app(AdminAuth::class)->csrf(), $token);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [];
    }

    /** Isi JSON 403 sesuai endpoint. @return array<string, string> */
    abstract protected function forbiddenBody(): array;

    protected function failedAuthorization(): never
    {
        throw new HttpResponseException(response()->json($this->forbiddenBody(), 403));
    }
}
