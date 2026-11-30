<?php

declare(strict_types=1);

namespace App\Http\Requests\Shop;

use App\Http\Payloads\Shop\CustomerRegisterPayload;

final class RegisterRequest extends ShopFormRequest
{
    public function payload(): CustomerRegisterPayload
    {
        return new CustomerRegisterPayload(
            fullName: trim($this->postedString('full_name')),
            email: trim($this->postedString('email')),
            password: $this->postedString('password'),
            confirmPassword: $this->postedString('confirm_password'),
        );
    }

    /** Nilai mentah untuk mengisi ulang form setelah error (old() versi lama, tanpa trim). */
    public function oldValue(string $key): string
    {
        return $this->postedString($key);
    }
}
