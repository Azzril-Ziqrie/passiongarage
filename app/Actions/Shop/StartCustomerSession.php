<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Login pelanggan ke sesi.
 *
 * Laravel auth (guard 'web', model User di tabel users) diisi bersama kunci sesi lama
 * session('user') = ['id','full_name','email','role'] yang dibaca checkout, cart, add-to-cart, dsb.
 */
final readonly class StartCustomerSession
{
    /** Kunci sesi lama ($_SESSION['user']). */
    public const SESSION_KEY = 'user';

    /** @return array{id: int, full_name: string, email: string, role: string} */
    public function handle(User $user): array
    {
        Auth::guard('web')->login($user);

        $sessionUser = [
            'id'        => (int) $user->getKey(),
            'full_name' => (string) $user->full_name,
            'email'     => (string) $user->email,
            'role'      => (string) $user->role,
        ];
        session([self::SESSION_KEY => $sessionUser]);

        return $sessionUser;
    }
}
