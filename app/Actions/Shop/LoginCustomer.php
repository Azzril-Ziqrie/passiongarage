<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Actions\Shop\Results\CustomerAuthResult;
use App\Http\Payloads\Shop\CustomerLoginPayload;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/** Login pelanggan (auth_api.php action=login): validasi, cek akun aktif & password bcrypt, lalu buka sesi. */
final readonly class LoginCustomer
{
    public function __construct(
        private StartCustomerSession $startCustomerSession,
    ) {}

    public function handle(CustomerLoginPayload $payload): CustomerAuthResult
    {
        if ($payload->email === '' || $payload->password === '') {
            return CustomerAuthResult::failed('Please enter your email and password.', 422);
        }
        if (filter_var($payload->email, FILTER_VALIDATE_EMAIL) === false) {
            return CustomerAuthResult::failed('Please enter a valid email address.', 422);
        }

        $user = User::query()->where('email', $payload->email)->first();

        if ($user === null || (int) ($user->getRawOriginal('is_active') ?? 0) !== 1) {
            return CustomerAuthResult::failed('Account not found or inactive.', 401);
        }
        if (!Hash::check($payload->password, (string) $user->getRawOriginal('password'))) {
            return CustomerAuthResult::failed('Invalid email or password.', 401);
        }

        $this->startCustomerSession->handle($user);

        return new CustomerAuthResult(user: $user);
    }
}
