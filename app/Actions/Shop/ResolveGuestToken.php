<?php

declare(strict_types=1);

namespace App\Actions\Shop;

/**
 * Token keranjang tamu. Tamu tidak punya user_id, jadi carts.guest_token memakai token acak
 * yang disimpan di session('guest_token') (kunci sesi lama) supaya cart-nya konsisten antar request.
 */
final readonly class ResolveGuestToken
{
    public const SESSION_KEY = 'guest_token';

    public function handle(): string
    {
        if (empty(session(self::SESSION_KEY))) {
            session([self::SESSION_KEY => bin2hex(random_bytes(16))]);
        }
        return (string) session(self::SESSION_KEY);
    }
}
