<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\SiteLockPayload;
use App\Support\SiteLockRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class SaveSiteLockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'lock_message' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $newPassword = $this->newPassword();
                if ($newPassword !== '' && mb_strlen(SiteLockRules::normalizePassword($newPassword)) < SiteLockRules::MIN_LENGTH) {
                    $validator->errors()->add(
                        'new_password',
                        'Password must be at least ' . SiteLockRules::MIN_LENGTH . ' characters (spaces not counted).'
                    );
                }
            },
        ];
    }

    public function payload(): SiteLockPayload
    {
        $newPassword = $this->newPassword();

        return new SiteLockPayload(
            enabled: !empty($this->input('enabled')),
            message: (string) $this->input('lock_message', ''),
            newPassword: $newPassword !== '' ? $newPassword : null,
        );
    }

    private function newPassword(): string
    {
        return trim((string) $this->input('new_password', ''));
    }
}
