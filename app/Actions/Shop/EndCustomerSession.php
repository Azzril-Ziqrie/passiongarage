<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use Illuminate\Support\Facades\Auth;

/** logout.php lama: $_SESSION = []; session_destroy() — logout Laravel auth + kosongkan seluruh sesi. */
final readonly class EndCustomerSession
{
    public function handle(): void
    {
        Auth::guard('web')->logout();
        session()->invalidate();
        session()->regenerateToken();
    }
}
