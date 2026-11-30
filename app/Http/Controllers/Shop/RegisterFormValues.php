<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use Illuminate\Http\Request;

/**
 * Nilai awal form register: prefill ?name / ?email (di-trim, dari modal akun) lebih dulu,
 * kalau kosong nilai POST sebelumnya (old() versi lama).
 */
final class RegisterFormValues
{
    /** @return array{fullNameValue: string, emailValue: string} */
    public static function from(Request $request, string $oldFullName, string $oldEmail): array
    {
        $prefillName = trim(self::queryString($request, 'name'));
        $prefillEmail = trim(self::queryString($request, 'email'));

        return [
            'fullNameValue' => $prefillName ?: $oldFullName,
            'emailValue'    => $prefillEmail ?: $oldEmail,
        ];
    }

    private static function queryString(Request $request, string $key): string
    {
        $value = $request->query($key, '');
        return is_scalar($value) ? (string) $value : '';
    }
}
