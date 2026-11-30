<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Actions\Shop\Results\CustomerAuthResult;
use App\Http\Payloads\Shop\CustomerRegisterPayload;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Daftar akun pelanggan (register.php & auth_api.php action=register), lalu langsung login.
 * Urutan & teks validasi sama dengan versi lama. Error database dibiarkan dilempar ke pemanggil.
 */
final readonly class RegisterCustomer
{
    public const MIN_PASSWORD_LENGTH = 6;
    public const ROLE_CUSTOMER = 'customer';

    public function __construct(
        private StartCustomerSession $startCustomerSession,
    ) {}

    public function handle(CustomerRegisterPayload $payload): CustomerAuthResult
    {
        $error = $this->validationError($payload);
        if ($error !== null) {
            return CustomerAuthResult::failed($error, 422);
        }

        if (User::query()->where('email', $payload->email)->exists()) {
            return CustomerAuthResult::failed('This email is already registered.', 409);
        }

        $user = User::query()->create([
            'full_name' => $payload->fullName,
            'email'     => $payload->email,
            'password'  => Hash::make($payload->password),
            'role'      => self::ROLE_CUSTOMER,
            'is_active' => 1,
        ]);
        $user->setAttribute('role', self::ROLE_CUSTOMER);

        $this->startCustomerSession->handle($user);

        return new CustomerAuthResult(user: $user);
    }

    private function validationError(CustomerRegisterPayload $payload): ?string
    {
        return match (true) {
            $payload->fullName === '' || $payload->email === ''
                || $payload->password === '' || $payload->confirmPassword === '' => 'Please complete all required fields.',
            filter_var($payload->email, FILTER_VALIDATE_EMAIL) === false => 'Please enter a valid email address.',
            strlen($payload->password) < self::MIN_PASSWORD_LENGTH => 'Password must be at least 6 characters.',
            $payload->password !== $payload->confirmPassword => 'Password confirmation does not match.',
            default => null,
        };
    }
}
