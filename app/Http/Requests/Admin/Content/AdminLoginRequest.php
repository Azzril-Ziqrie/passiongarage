<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\AdminLoginPayload;
use Illuminate\Foundation\Http\FormRequest;

final class AdminLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'password' => ['nullable', 'string'],
            'next'     => ['nullable', 'string'],
        ];
    }

    public function payload(): AdminLoginPayload
    {
        return new AdminLoginPayload(
            password: (string) $this->input('password', ''),
            // sama dengan versi lama: $_GET['next'] ?? $_POST['next']
            next: (string) ($this->query('next') ?? $this->input('next', '')),
        );
    }
}
