<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkout;

use App\Actions\Checkout\CheckoutMode;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Basis FormRequest area checkout.
 *
 * Halaman & endpoint lama memvalidasi sendiri dan menampilkan pesan error di halaman / JSON (bukan redirect
 * dengan error bag), jadi aturan di sini sengaja longgar: Action yang menghasilkan pesan yang sama persis
 * dengan versi PHP native. Nilai dibaca seperti $_POST lama: string di-trim, kosong = ''.
 */
abstract class CheckoutFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [];
    }

    /** Nilai POST (body) sebagai string ter-trim; '' kalau tidak ada. Sama dengan trim((string)($_POST[$key] ?? '')). */
    protected function postedString(string $key): string
    {
        $value = $this->request->all()[$key] ?? '';
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /** Nilai POST mentah (tanpa trim) sebagai string. */
    protected function postedRaw(string $key): string
    {
        $value = $this->request->all()[$key] ?? '';
        return is_scalar($value) ? (string) $value : '';
    }

    protected function postedInt(string $key, int $default = 0): int
    {
        $value = $this->request->all()[$key] ?? $default;
        return is_scalar($value) ? (int) $value : $default;
    }

    protected function postedFloat(string $key): float
    {
        $value = $this->request->all()[$key] ?? 0;
        return is_scalar($value) ? (float) $value : 0.0;
    }

    /** Nilai query string ($_GET) sebagai string ter-trim. */
    protected function queryString(string $key): string
    {
        $value = $this->query->all()[$key] ?? '';
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /** Mode checkout: $_POST['checkout_mode'] ?? $_GET['mode'] ?? 'cart'. */
    public function checkoutMode(): CheckoutMode
    {
        $posted = $this->request->all()['checkout_mode'] ?? null;
        $value = $posted ?? ($this->query->all()['mode'] ?? 'cart');
        return CheckoutMode::fromInput(is_scalar($value) ? (string) $value : 'cart');
    }
}
