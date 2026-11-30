<?php

declare(strict_types=1);

namespace App\Http\Requests\Storefront;

use App\Http\Payloads\Storefront\NewsletterPayload;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Kotak newsletter di footer (dulu newsletter.php). Jawaban JSON lama: {success, message}.
 * Honeypot "company" terisi → dianggap bot, validasi email dilewati (controller membalas sukses palsu).
 */
final class NewsletterRequest extends FormRequest
{
    public const EMAIL_MAX_BYTES = 190;
    public const INVALID_MESSAGE = 'Please enter a valid email address.';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        if ($this->isHoneypotFilled()) {
            return [];
        }

        return [
            'email' => [
                static function (string $attribute, mixed $value, Closure $fail): void {
                    $email = trim(is_string($value) ? $value : '');
                    if ($email === '' || strlen($email) > self::EMAIL_MAX_BYTES || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                        $fail(self::INVALID_MESSAGE);
                    }
                },
            ],
        ];
    }

    /** Validasi gagal → 422 dengan bentuk JSON yang dibaca footer JS. */
    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => self::INVALID_MESSAGE,
        ], 422));
    }

    public function payload(): NewsletterPayload
    {
        return new NewsletterPayload(
            email: mb_strtolower(trim((string) $this->input('email', ''))),
            isBot: $this->isHoneypotFilled(),
        );
    }

    private function isHoneypotFilled(): bool
    {
        return trim((string) $this->input('company', '')) !== '';
    }
}
