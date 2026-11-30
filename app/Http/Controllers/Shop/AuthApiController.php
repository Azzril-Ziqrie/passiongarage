<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Actions\Shop\LoginCustomer;
use App\Actions\Shop\RegisterCustomer;
use App\Actions\Shop\Results\CustomerAuthResult;
use App\Actions\Shop\StartCustomerSession;
use App\Http\Requests\Shop\AuthApiRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * POST /auth_api(.php) — modal akun (site.js): action=login|register.
 * Respons sama dengan versi lama: {ok, message[, user, redirect]} + status 200/400/401/405/409/422/500.
 */
final readonly class AuthApiController
{
    private const REDIRECT_HOME = 'index.php';
    private const REDIRECT_ADMIN = 'admin/dashboard.php';
    private const ROLE_ADMIN = 'admin';

    public function __construct(
        private LoginCustomer $loginCustomer,
        private RegisterCustomer $registerCustomer,
    ) {}

    public function __invoke(AuthApiRequest $request): JsonResponse
    {
        if (!$request->isMethod('POST')) {
            return $this->respond(405, false, 'Method not allowed.');
        }

        $payload = $request->payload();
        if (!$payload->isKnownAction()) {
            Log::error('[auth_api] Unknown action. POST keys: ' . implode(',', array_keys($request->request->all()))
                . ' | raw: ' . $request->getContent());
            return $this->respond(400, false, 'Unknown action.');
        }

        try {
            if ($payload->isLogin()) {
                $result = $this->loginCustomer->handle($payload->login);
                $role = (string) session(StartCustomerSession::SESSION_KEY . '.role', '');
                $redirect = $role === self::ROLE_ADMIN ? self::REDIRECT_ADMIN : self::REDIRECT_HOME;
                return $this->authResponse($result, 'Signed in.', $redirect);
            }

            $result = $this->registerCustomer->handle($payload->register);
            return $this->authResponse($result, 'Account created.', self::REDIRECT_HOME);
        } catch (Throwable $e) {
            Log::error('[auth_api] ' . $e->getMessage());
            return $this->respond(500, false, 'Server error. Please try again.');
        }
    }

    private function authResponse(CustomerAuthResult $result, string $message, string $redirect): JsonResponse
    {
        if (!$result->succeeded()) {
            return $this->respond($result->status, false, $result->error);
        }

        return $this->respond(200, true, $message, [
            'user'     => session(StartCustomerSession::SESSION_KEY),
            'redirect' => $redirect,
        ]);
    }

    /** @param array<string, mixed> $extra */
    private function respond(int $status, bool $ok, string $message = '', array $extra = []): JsonResponse
    {
        return response()->json(array_merge(['ok' => $ok, 'message' => $message], $extra), $status);
    }
}
