<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Orders\MarkOrderPaid;
use App\Exceptions\KaseraApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Kasera Pay API client. Docs: https://pay.kasera.id/docs  (dulu config/kasera.php + config/kasera_client.php)
 *
 * Dipakai checkout (buat payment request, tampilkan QRIS/VA, cek status) dan kasera-webhook (verifikasi signature).
 * Konfigurasi: config('passion.kasera') — enabled, api_base_url, api_key, webhook_secret; return_url memakai
 * config('passion.site_url') (dulu SITE_BASE_URL).
 */
final class KaseraClient
{
    private const TIMEOUT_SECONDS = 20;

    private const CONNECT_TIMEOUT_SECONDS = 10;

    private const METHODS_CACHE_SECONDS = 600;

    private const SYNC_THROTTLE_SECONDS = 10;

    private const EXPIRES_IN_MINUTES = 60;

    /** Di atas nominal ini Kasera mewajibkan delivery_date + delivery_terms_shown (422 kalau tidak ada). */
    private const DELIVERY_DATE_ABOVE_IDR = 1000000;

    private const VA_PREFIX = 'va_';

    private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    private const PAID_STATUSES = ['succeeded', 'paid', 'success', 'settlement', 'completed'];

    private const FAILED_STATUSES = ['expired', 'failed', 'cancelled', 'canceled', 'rejected'];

    public function __construct(
        private readonly CurrencyService $currency,
        private readonly MailService $mail,
        private readonly MarkOrderPaid $markOrderPaid,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) config('passion.kasera.enabled');
    }

    public function webhookSecret(): string
    {
        return (string) config('passion.kasera.webhook_secret', '');
    }

    /** @throws KaseraApiException */
    public function request(string $method, string $path, ?array $body = null, ?string $idempotencyKey = null): array
    {
        $url = rtrim((string) config('passion.kasera.api_base_url'), '/').'/'.ltrim($path, '/');

        $headers = [
            'Authorization' => 'Bearer '.config('passion.kasera.api_key'),
            'Content-Type' => 'application/json',
        ];
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        $client = Http::withHeaders($headers)
            ->timeout(self::TIMEOUT_SECONDS)
            ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS);
        if ($body !== null) {
            $client = $client->withBody((string) json_encode($body, self::JSON_FLAGS), 'application/json');
        }

        try {
            $response = $client->send(strtoupper($method), $url);
        } catch (ConnectionException $e) {
            throw new KaseraApiException('Kasera Pay connection error: '.$e->getMessage());
        }

        $status = $response->status();
        $decoded = json_decode($response->body(), true);
        if (! is_array($decoded)) {
            $e = new KaseraApiException('Kasera Pay returned an invalid response (HTTP '.$status.').');
            $e->httpStatus = $status;
            throw $e;
        }

        if ($status >= 400) {
            $message = $decoded['message'] ?? ($decoded['error']['message'] ?? 'Kasera Pay request failed.');
            $e = new KaseraApiException('Kasera Pay error ('.$status.'): '.$message);
            $e->httpStatus = $status;
            $e->errorData = $decoded;
            throw $e;
        }

        return $decoded;
    }

    /** POST /v1/transactions */
    public function createTransaction(array $payload, string $idempotencyKey): array
    {
        return $this->request('POST', '/transactions', $payload, $idempotencyKey);
    }

    /** GET /v1/transactions/{id} */
    public function getTransaction(string $paymentRequestId): array
    {
        return $this->request('GET', '/transactions/'.rawurlencode($paymentRequestId));
    }

    /**
     * Verifikasi header Kasera-Signature-V1: "t=<unix>,v1=<hex>[,v1=<hex>]".
     * v1 = HMAC-SHA256(secret, "<t>.<rawBody>"). Menolak selisih waktu > toleransi
     * (anti-replay) dan menerima kalau SALAH SATU v1 cocok (masa tenggang rotasi secret).
     */
    public function verifyWebhookSignatureV1(string $rawBody, string $headerValue, string $secret, int $toleranceSeconds = 300): bool
    {
        $t = null;
        $signatures = [];
        foreach (explode(',', $headerValue) as $part) {
            $part = trim($part);
            if (str_starts_with($part, 't=')) {
                $t = (int) substr($part, 2);
            } elseif (str_starts_with($part, 'v1=')) {
                $signatures[] = substr($part, 3);
            }
        }
        if ($t === null || ! $signatures) {
            return false;
        }
        if (abs(time() - $t) > $toleranceSeconds) {
            return false;
        }

        $expected = hash_hmac('sha256', $t.'.'.$rawBody, $secret);
        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }

    /** Fallback header lama (deprecated di sisi Kasera): HMAC-SHA256 polos atas raw body, tanpa timestamp. */
    public function verifyWebhookSignatureLegacy(string $rawBody, string $headerValue, string $secret): bool
    {
        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, trim($headerValue));
    }

    /** Best-effort normalisasi nomor telepon Indonesia ke format E.164 (+62...). */
    public function normalizePhoneE164(string $phone, string $defaultCountryDialCode = '62'): string
    {
        $digits = preg_replace('/[^\d+]/', '', trim($phone)) ?? '';
        if ($digits === '') {
            return '';
        }
        if ($digits[0] === '+') {
            return $digits;
        }
        if (str_starts_with($digits, '0')) {
            return '+'.$defaultCountryDialCode.substr($digits, 1);
        }
        if (str_starts_with($digits, $defaultCountryDialCode)) {
            return '+'.$digits;
        }

        return '+'.$defaultCountryDialCode.$digits;
    }

    /**
     * Metode pembayaran Kasera yang ditawarkan di halaman pembayaran (kode → label).
     * Kode harus sesuai dokumentasi Kasera (payment_methods). Hapus baris untuk menyembunyikan metode.
     */
    public function paymentMethods(): array
    {
        return [
            'qris' => 'QRIS',
            'va_bca' => 'BCA Virtual Account',
            'va_bri' => 'BRI Virtual Account',
            'va_bni' => 'BNI Virtual Account',
            'va_mandiri' => 'Mandiri Virtual Account',
            'va_permata' => 'Permata Virtual Account',
            'va_cimb' => 'CIMB Niaga Virtual Account',
            'va_danamon' => 'Danamon Virtual Account',
            'va_maybank' => 'Maybank Virtual Account',
        ];
    }

    /**
     * Metode yang benar-benar aktif di akun Kasera (GET /v1/payment_methods), di-cache 10 menit.
     * Dipotong ke daftar paymentMethods(). Kalau API gagal, pakai daftar statis.
     *
     * @return array<string,string> kode => label
     */
    public function enabledMethods(): array
    {
        $all = $this->paymentMethods();
        $cacheKey = 'kasera-methods-'.md5(config('passion.kasera.api_base_url').config('passion.kasera.api_key'));
        $codes = Cache::get($cacheKey);
        if (! is_array($codes)) {
            try {
                $res = $this->request('GET', '/payment_methods');
                $codes = array_values(array_filter(array_map(static fn (mixed $m): mixed => $m['code'] ?? null, $res['data'] ?? [])));
                if ($codes) {
                    Cache::put($cacheKey, $codes, self::METHODS_CACHE_SECONDS);
                }
            } catch (Throwable $e) {
                Log::error('[kasera] could not load payment methods: '.$e->getMessage());
            }
        }
        if (! is_array($codes) || ! $codes) {
            return $all;
        }

        return array_intersect_key($all, array_flip($codes));
    }

    /** Batas nominal (IDR) per metode langsung: [min, max]. */
    public function amountLimits(string $method): array
    {
        return $method === 'qris' ? [1000, 10000000] : [10000, 10000000];
    }

    /**
     * Tanggal pengiriman yang dijanjikan (YYYY-MM-DD, WIB): tanggal order + passion.kasera.delivery_days,
     * tidak pernah sebelum hari ini. null = nominal tidak mewajibkannya. Halaman bayar WAJIB menampilkan
     * tanggal yang sama, karena payload menyatakan delivery_terms_shown.
     */
    public function deliveryDate(int $amountIdr, ?string $orderedAt = null): ?string
    {
        if ($amountIdr <= self::DELIVERY_DATE_ABOVE_IDR) {
            return null;
        }
        $zone = 'Asia/Jakarta';
        $date = ($orderedAt ? Carbon::parse($orderedAt)->setTimezone($zone) : Carbon::now($zone))
            ->addDays((int) config('passion.kasera.delivery_days', 3))
            ->toDateString();

        return max($date, Carbon::now($zone)->toDateString());
    }

    /** Status Kasera yang berarti sudah dibayar. */
    public function isPaidStatus(string $status): bool
    {
        return in_array(strtolower($status), self::PAID_STATUSES, true);
    }

    /** customer.name VA: maks 30 karakter ASCII, hanya [A-Za-z0-9 .,'-]. */
    public function asciiName(string $name): string
    {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        $ascii = preg_replace("/[^A-Za-z0-9 .,'-]/", '', (string) $ascii) ?? '';
        $ascii = trim(substr(trim($ascii), 0, 30));

        return $ascii !== '' ? $ascii : 'Customer';
    }

    /**
     * Nominal order dalam IDR (bilangan bulat) untuk ditagihkan lewat Kasera.
     * Order USD dikonversi memakai kurs toko (rateFromIdr); order lama bermata uang IDR dipakai apa adanya.
     */
    public function amountIdr(array|object $order): int
    {
        $order = dd_row($order);
        $total = (float) ($order['grand_total'] ?? 0);

        return (int) round($this->currency->orderCurrency($order) === 'IDR' ? $total : $this->currency->convertToIdr($total));
    }

    /**
     * Susun payload payment request. $paymentMethod (mis. 'qris', 'va_bca') membuat halaman
     * Kasera langsung menampilkan metode itu; null = pembeli memilih sendiri di halaman Kasera.
     */
    public function buildPayload(array|object $order, ?string $paymentMethod = null): array
    {
        $order = dd_row($order);
        $amountIdr = $this->amountIdr($order);

        $payload = [
            'amount' => $amountIdr,
            'description' => 'Order '.$order['order_number'],
            'external_id' => $order['order_number'],
            'merchant_ref' => $order['order_number'],
            'customer' => [
                'name' => (string) $order['full_name'],
                'email' => (string) $order['email'],
                'phone' => $this->normalizePhoneE164((string) $order['phone']),
            ],
            // /index.php tetap dilayani Laravel sebagai "/" (front controller), sama dengan URL lama.
            'return_url' => rtrim((string) config('passion.site_url'), '/').'/index.php?kasera_verify=1&order='.urlencode((string) $order['order_number']),
            'expires_in_minutes' => self::EXPIRES_IN_MINUTES,
        ];
        if ($paymentMethod !== null && $paymentMethod !== '') {
            // Metode langsung (QRIS / VA): QR atau nomor VA ditampilkan di halaman kita, tanpa checkout.steps.
            $payload['payment_methods'] = [$paymentMethod];
            if (str_starts_with($paymentMethod, self::VA_PREFIX)) {
                $payload['customer']['name'] = $this->asciiName((string) $order['full_name']);
            }
        } else {
            // Tanpa metode: pembeli memilih sendiri di halaman Kasera Checkout; data pembeli kita sudah ada.
            $payload['checkout'] = ['steps' => ['payment_method', 'payment']];
        }

        $deliveryDate = $this->deliveryDate($amountIdr, $order['created_at'] ?? null);
        if ($deliveryDate !== null) {
            $payload['delivery_date'] = $deliveryDate;
            $payload['delivery_terms_shown'] = true;
        }

        return $payload;
    }

    /**
     * Buat (atau buat ulang) payment request Kasera Pay untuk sebuah order, lalu
     * simpan payment_request_id & checkout_url ke tabel orders.
     *
     * Kasera Pay hanya menerima IDR — order dalam USD dikonversi ke IDR lewat amountIdr()
     * supaya nilai yang di-charge sinkron dengan yang dilihat pembeli.
     *
     * Idempotency per metode: memilih QRIS dua kali memakai tagihan yang sama,
     * tapi pindah ke VA membuat tagihan baru (key yang sama akan mengembalikan tagihan lama).
     *
     * @throws RuntimeException|KaseraApiException
     */
    public function ensureTransactionForOrder(array|object $order, ?string $paymentMethod = null): array
    {
        $order = dd_row($order);
        if ($paymentMethod !== null && $paymentMethod !== '') {
            if (! isset($this->paymentMethods()[$paymentMethod])) {
                throw new RuntimeException('Invalid payment method.');
            }
            // Nominal selalu dari database (bukan dari browser); batas per metode dicek di sini.
            $amountIdr = $this->amountIdr($order);
            [$min, $max] = $this->amountLimits($paymentMethod);
            if ($amountIdr < $min || $amountIdr > $max) {
                throw new RuntimeException('Amount is outside the allowed range for this payment method.');
            }
        }
        $payload = $this->buildPayload($order, $paymentMethod);

        $idempotencyKey = 'order-'.$order['order_number'].($paymentMethod ? '-'.$paymentMethod : '');
        // Coba lagi setelah kedaluwarsa harus membuat transaksi baru, bukan mengulang yang lama.
        if (($order['payment_status'] ?? '') === 'expired') {
            $idempotencyKey .= '-r'.time();
        }
        // Body berbeda dengan key sama ditolak Kasera (409), jadi tanggal ikut masuk ke key.
        if (isset($payload['delivery_date'])) {
            $idempotencyKey .= '-d'.str_replace('-', '', $payload['delivery_date']);
        }
        $response = $this->createTransaction($payload, $idempotencyKey);

        $paymentData = $paymentMethod ? json_encode([
            'payment' => $response['payment'] ?? null,
            'instructions' => $response['instructions'] ?? null,
            'expires_at' => $response['expires_at'] ?? null,
        ], self::JSON_FLAGS) : null;

        DB::update(
            'UPDATE orders
             SET kasera_payment_request_id = ?,
                 kasera_checkout_url       = ?,
                 kasera_payment_method     = ?,
                 kasera_payment_data       = ?,
                 payment_provider          = ?,
                 payment_status            = CASE WHEN payment_status = \'expired\' THEN \'pending\' ELSE payment_status END,
                 updated_at                = NOW()
             WHERE id = ?',
            [
                $response['id'] ?? null,
                $response['checkout_url'] ?? null,
                $paymentMethod ?: null,
                $paymentData,
                'kasera_pay',
                $order['id'],
            ]
        );

        return $response;
    }

    /**
     * Cadangan webhook: tanya Kasera langsung status transaksi order ini dan sinkronkan.
     * Endpoint pemanggilnya publik, jadi dibatasi 1x per 10 detik per order (Cache lock).
     *
     * @return string payment_status order setelah sinkronisasi
     */
    public function syncOrderStatus(array|object $order): string
    {
        $order = dd_row($order);
        $current = strtolower((string) $order['payment_status']);
        $prid = (string) ($order['kasera_payment_request_id'] ?? '');
        if ($current !== 'pending' || $prid === '') {
            return $current;
        }

        if (! Cache::add('kasera-sync-'.md5((string) $order['order_number']), 1, self::SYNC_THROTTLE_SECONDS)) {
            return $current;
        }

        try {
            $tx = $this->getTransaction($prid);
            $status = strtolower((string) ($tx['status'] ?? ''));
            if ($this->isPaidStatus($status)) {
                $paid = $this->markOrderPaid->handle((int) $order['id'], 'kasera_pay', $prid, 'Payment confirmed via Kasera status check.');
                if (! $paid['already_paid']) {
                    $this->sendInvoiceSafe((int) $order['id']);
                }

                return 'paid';
            }
            if (in_array($status, self::FAILED_STATUSES, true)) {
                DB::update("UPDATE orders SET payment_status = 'expired', updated_at = NOW() WHERE id = ? AND payment_status = 'pending'", [$order['id']]);

                return 'expired';
            }
        } catch (Throwable $e) {
            Log::error('[kasera] sync failed for order '.$order['order_number'].': '.$e->getMessage());
        }

        return $current;
    }

    /** Kirim invoice tanpa pernah menggagalkan konfirmasi pembayaran; kegagalan dicatat ke log. */
    public function sendInvoiceSafe(int $orderId): void
    {
        try {
            $row = DB::table('orders')->where('id', $orderId)->first();
            if ($row && ! $this->mail->sendInvoiceEmail((array) $row)) {
                Log::error('[kasera] invoice email failed for order '.$row->order_number);
            }
        } catch (Throwable $e) {
            Log::error('[kasera] invoice email error for order id '.$orderId.': '.$e->getMessage());
        }
    }
}
