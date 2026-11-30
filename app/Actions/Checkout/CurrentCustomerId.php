<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

/**
 * Id pelanggan yang login untuk checkout, atau null (tamu). Membaca kunci sesi lama session('user.id')
 * (dulu isset($_SESSION['user']['id'])) yang diisi login pelanggan.
 */
final readonly class CurrentCustomerId
{
    public function handle(): ?int
    {
        $id = session('user.id');
        return $id !== null ? (int) $id : null;
    }
}
