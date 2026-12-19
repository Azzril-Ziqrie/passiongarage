<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;

/** Alert halaman: flash 'message' / 'error' dari aksi POST, atau error validasi FormRequest pertama. */
trait ReadsFlashAlerts
{
    /** @return array{message: string, error: string} */
    protected function alerts(Request $request): array
    {
        $session = $request->session();
        $errors = $session->get('errors');
        $validationError = $errors instanceof ViewErrorBag ? (string) $errors->first() : '';

        $tooLarge = $request->query('too_large') ? 'File is too large (server limit '.ini_get('post_max_size').').' : '';

        return [
            'message' => (string) $session->get('message', ''),
            'error'   => (string) ($session->get('error') ?: $validationError ?: $tooLarge),
        ];
    }
}
