<?php

declare(strict_types=1);

namespace App\Http\Requests\Shop;

use App\Http\Payloads\Shop\AuthApiPayload;
use App\Http\Payloads\Shop\CustomerLoginPayload;
use App\Http\Payloads\Shop\CustomerRegisterPayload;

final class AuthApiRequest extends ShopFormRequest
{
    public function payload(): AuthApiPayload
    {
        $email = trim($this->postedString('email'));
        $password = $this->postedString('password');

        return new AuthApiPayload(
            action: $this->postedString('action'),
            login: new CustomerLoginPayload(email: $email, password: $password),
            register: new CustomerRegisterPayload(
                fullName: trim($this->postedString('full_name')),
                email: $email,
                password: $password,
                confirmPassword: $this->postedString('confirm_password'),
            ),
        );
    }
}
