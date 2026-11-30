<?php

declare(strict_types=1);

namespace App\Http\Payloads\Shop;

/** Request ke auth_api: action 'login' | 'register' (lainnya ditolak) + data form akun. */
final readonly class AuthApiPayload
{
    public const ACTION_LOGIN    = 'login';
    public const ACTION_REGISTER = 'register';

    public function __construct(
        public string $action,
        public CustomerLoginPayload $login,
        public CustomerRegisterPayload $register,
    ) {}

    public function isKnownAction(): bool
    {
        return in_array($this->action, [self::ACTION_LOGIN, self::ACTION_REGISTER], true);
    }

    public function isLogin(): bool
    {
        return $this->action === self::ACTION_LOGIN;
    }
}
