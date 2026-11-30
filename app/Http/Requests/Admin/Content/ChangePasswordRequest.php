<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\ChangePasswordPayload;
use Illuminate\Foundation\Http\FormRequest;

/** Form "Change password" di dashboard. Pengecekan berurutan (pesan sama dengan versi lama) ada di ChangeAdminPassword. */
final class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'current_password' => ['nullable', 'string'],
            'new_password'     => ['nullable', 'string'],
            'confirm_password' => ['nullable', 'string'],
        ];
    }

    public function payload(): ChangePasswordPayload
    {
        return new ChangePasswordPayload(
            currentPassword: (string) $this->input('current_password', ''),
            newPassword: (string) $this->input('new_password', ''),
            confirmPassword: (string) $this->input('confirm_password', ''),
        );
    }
}
