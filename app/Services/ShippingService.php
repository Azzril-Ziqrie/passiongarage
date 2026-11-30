<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Ongkir: RajaOngkir/Komerce (domestik & destinasi) + tarif flat internasional.
 * (dulu config/rajaongkir.php, config/intl_shipping.php, dan LOGIKA endpoint config/calculate-*.php & config/get-*.php)
 *
 * Endpoint AJAX checkout memanggil method *Response() di bawah. Setiap method mengembalikan
 * ['status' => int HTTP, 'body' => array] dengan bentuk JSON SAMA PERSIS seperti endpoint lama
 * (checkout JS membaca result.raw.data / result.services). Controller cukup:
 *   $r = $shipping->domesticDestinationsResponse(...);
 *   return ShippingService::json($r);   // JSON_PRETTY_PRINT seperti versi lama
 */
final readonly class ShippingService
{
    /** Ongkir internasional flat, dalam USD. Ubah angka ini untuk mengganti tarif. (dulu INTL_FLAT_SHIPPING_USD) */
    public const INTL_FLAT_SHIPPING_USD = 25.00;

    /** Label layanan yang tampil di checkout dan tersimpan di order. (dulu INTL_SHIPPING_SERVICE) */
    public const INTL_SHIPPING_SERVICE = 'Shipping';

    public const BASE_CURRENCY = 'IDR';

    private const PRICE_SORTS = ['lowest', 'highest'];

    private const DEFAULT_LIMIT = 10;

    private const MAX_INTL_LIMIT = 50;

    private const TIMEOUT_SECONDS = 30;

    public function __construct(
        private CurrencyService $currency,
    ) {}

    /** Respons JSON seperti endpoint lama (pretty print). */
    public static function json(array $result): JsonResponse
    {
        return response()->json($result['body'], $result['status'], [], JSON_PRETTY_PRINT);
    }

    /** @return array{base_url: string, api_key: string, origin_city_id: int, default_weight_gram: int} */
    public function config(): array
    {
        return (array) config('passion.rajaongkir');
    }

    /* ── Internasional (flat, tanpa API) ─────────────────────────────── */

    /** Kurir internasional (kode => label). Hanya satu, jadi dipilih otomatis di checkout. */
    public function intlCouriers(): array
    {
        return ['pos' => 'POS Indonesia'];
    }

    /** Kode ISO => nama negara (config/intl_countries.php). Indonesia tidak ada: pakai mode Domestic. */
    public function intlCountries(): array
    {
        return (array) config('intl_countries', []);
    }

    /** Cari negara berdasarkan nama; hasil berbentuk [{country_id (kode ISO), country_name}]. */
    public function intlSearchCountries(string $search, int $limit = self::DEFAULT_LIMIT): array
    {
        $search = mb_strtolower(trim($search));
        if (mb_strlen($search) < 2) {
            return [];
        }
        $limit = max(1, min($limit, self::MAX_INTL_LIMIT));

        $rows = [];
        foreach ($this->intlCountries() as $code => $name) {
            if (mb_strpos(mb_strtolower($name), $search) !== false) {
                $rows[] = ['country_id' => $code, 'country_name' => $name];
            }
        }
        // Nama yang diawali kata kunci tampil lebih dulu.
        usort($rows, static function (array $a, array $b) use ($search): int {
            $aStarts = mb_strpos(mb_strtolower($a['country_name']), $search) === 0 ? 0 : 1;
            $bStarts = mb_strpos(mb_strtolower($b['country_name']), $search) === 0 ? 0 : 1;

            return $aStarts <=> $bStarts ?: strcmp($a['country_name'], $b['country_name']);
        });

        return array_slice($rows, 0, $limit);
    }

    /** Negara berdasarkan kode ISO → ['code' => kode, 'name' => nama]; null kalau tidak dikenal. */
    public function intlFindCountry(string $code): ?array
    {
        $code = strtoupper(trim($code));
        $name = $this->intlCountries()[$code] ?? null;

        return $name !== null ? ['code' => $code, 'name' => $name] : null;
    }

    /**
     * Layanan pengiriman internasional ke satu negara: satu tarif flat. Null kalau negara atau kurir tidak valid.
     *
     * Alur ongkir toko menghitung dalam IDR lalu mengonversi ke USD, jadi tarif flat USD dikonversi ke
     * IDR dengan kurs yang sama — hasilnya kembali tepat INTL_FLAT_SHIPPING_USD di sisi pembeli.
     */
    public function intlShippingServices(string $countryCode, string $courier): ?array
    {
        $courier = strtolower(trim($courier));
        if (! isset($this->intlCouriers()[$courier]) || ! $this->intlFindCountry($countryCode)) {
            return null;
        }

        return [[
            'service' => self::INTL_SHIPPING_SERVICE,
            'code' => $courier,
            'description' => '',
            'cost' => $this->currency->convertToIdr(self::INTL_FLAT_SHIPPING_USD),
            'currency' => self::BASE_CURRENCY,
            'etd' => null,
        ]];
    }

    /* ── Respons endpoint (dulu config/*.php) ─────────────────────────── */

    /** GET /config/get-intl-countries.php?search=&limit= */
    public function intlCountriesResponse(string $search, int $limit): array
    {
        if ($limit <= 0) {
            $limit = self::DEFAULT_LIMIT;
        }
        // Bentuk respons disamakan dengan endpoint lama: frontend membaca result.raw.data
        try {
            $countries = $this->intlSearchCountries(trim($search), $limit);
        } catch (Throwable $e) {
            return ['status' => 502, 'body' => ['success' => false, 'message' => $e->getMessage()]];
        }

        return ['status' => 200, 'body' => [
            'success' => true,
            'http_code' => 200,
            'message' => 'OK',
            'raw' => ['data' => $countries],
        ]];
    }

    /** POST /config/calculate-intl-shipping.php (destination = kode ISO, courier) */
    public function calculateIntlShippingResponse(string $destination, string $courier): array
    {
        $destination = trim($destination);
        $courier = trim($courier);
        if ($destination === '' || $courier === '') {
            return ['status' => 422, 'body' => ['success' => false, 'message' => 'Destination and courier are required.']];
        }
        try {
            $services = $this->intlShippingServices($destination, $courier);
        } catch (Throwable $e) {
            return ['status' => 502, 'body' => ['success' => false, 'message' => $e->getMessage()]];
        }
        if ($services === null) {
            return ['status' => 422, 'body' => ['success' => false, 'message' => 'Shipping to this destination with this courier is not available.']];
        }

        return ['status' => 200, 'body' => [
            'success' => true,
            'http_code' => 200,
            'message' => 'OK',
            'base_currency' => self::BASE_CURRENCY,
            'services' => $services,
        ]];
    }

    /** GET /config/get-domestic-destinations.php?search=&limit=&offset= */
    public function domesticDestinationsResponse(string $search, int $limit, int $offset): array
    {
        return $this->destinationsResponse('domestic-destination', $search, $limit, $offset);
    }

    /** GET /config/get-international-destinations.php?search=&limit=&offset= (RajaOngkir; tidak dipakai checkout saat ini) */
    public function internationalDestinationsResponse(string $search, int $limit, int $offset): array
    {
        return $this->destinationsResponse('international-destination', $search, $limit, $offset);
    }

    /** POST /config/calculate-domestic-shipping.php (destination, courier, weight, price) */
    public function calculateDomesticShippingResponse(string $destination, string $courier, int $weight, string $price): array
    {
        return $this->costResponse('domestic-cost', $destination, $courier, $weight, $price, false);
    }

    /** POST /config/calculate-shipping.php — biaya internasional via RajaOngkir (endpoint lama, tidak dipakai checkout saat ini). */
    public function calculateShippingResponse(string $destination, string $courier, int $weight, string $price): array
    {
        return $this->costResponse('international-cost', $destination, $courier, $weight, $price, true);
    }

    /**
     * Normalisasi respons RajaOngkir ke daftar layanan [{service, code, description, cost, currency, etd, raw_row}].
     * $extendedShapes = true juga membaca rajaongkir.result / rajaongkir.data (dulu normalizeRajaOngkirServices()
     * di calculate-shipping.php); false = normalizeDomesticServices() di calculate-domestic-shipping.php.
     */
    public function normalizeServices(array $raw, bool $extendedShapes = false): array
    {
        $rows = match (true) {
            isset($raw['data']) && is_array($raw['data']) => $raw['data'],
            isset($raw['results']) && is_array($raw['results']) => $raw['results'],
            isset($raw['rajaongkir']['results']) && is_array($raw['rajaongkir']['results']) => $raw['rajaongkir']['results'],
            $extendedShapes && isset($raw['rajaongkir']['result']) && is_array($raw['rajaongkir']['result']) => $raw['rajaongkir']['result'],
            $extendedShapes && isset($raw['rajaongkir']['data']) && is_array($raw['rajaongkir']['data']) => $raw['rajaongkir']['data'],
            default => [],
        };

        $normalized = [];
        foreach ($rows as $row) {
            $cost = match (true) {
                isset($row['cost']) && ! is_array($row['cost']) => (float) $row['cost'],
                isset($row['cost'][0]['value']) => (float) $row['cost'][0]['value'],
                isset($row['value']) => (float) $row['value'],
                default => 0.0,
            };

            $normalized[] = [
                'service' => $row['service'] ?? ($row['description'] ?? ($row['name'] ?? ($row['code'] ?? 'Service'))),
                'code' => $row['code'] ?? null,
                'description' => $row['description'] ?? null,
                'cost' => $cost,
                'currency' => self::BASE_CURRENCY,
                'etd' => $row['etd'] ?? ($row['estimated'] ?? null),
                'raw_row' => $row,
            ];
        }

        return $normalized;
    }

    private function destinationsResponse(string $endpoint, string $search, int $limit, int $offset): array
    {
        try {
            $search = trim($search);
            if ($limit <= 0) {
                $limit = self::DEFAULT_LIMIT;
            }
            if ($search === '') {
                return ['status' => 422, 'body' => ['success' => false, 'message' => 'Search is required.']];
            }

            $config = $this->config();
            $url = rtrim((string) $config['base_url'], '/')
                .'/destination/'.$endpoint.'?search='.urlencode($search)
                .'&limit='.$limit
                .'&offset='.$offset;

            try {
                $response = Http::withHeaders(['key' => (string) $config['api_key'], 'Accept' => 'application/json'])
                    ->timeout(self::TIMEOUT_SECONDS)
                    ->get($url);
            } catch (ConnectionException $e) {
                return ['status' => 500, 'body' => [
                    'success' => false,
                    'message' => 'Failed to connect to RajaOngkir.',
                    'curl_error' => $e->getMessage(),
                ]];
            }

            $data = json_decode($response->body(), true);
            if (! is_array($data)) {
                return ['status' => 500, 'body' => [
                    'success' => false,
                    'message' => 'Invalid JSON response from RajaOngkir.',
                    'raw_text' => $response->body(),
                ]];
            }

            // raw dipertahankan: frontend checkout mem-parsing result.raw.data
            return ['status' => 200, 'body' => [
                'success' => $response->successful(),
                'http_code' => $response->status(),
                'message' => $data['meta']['message'] ?? ($data['message'] ?? 'Response received'),
                'raw' => $data,
            ]];
        } catch (Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    private function costResponse(string $endpoint, string $destination, string $courier, int $weight, string $price, bool $extendedShapes): array
    {
        try {
            $config = $this->config();
            $destination = trim($destination);
            $courier = trim($courier);
            $price = trim($price);

            if ($destination === '' || $courier === '') {
                return ['status' => 422, 'body' => [
                    'success' => false,
                    'message' => 'Destination and courier are required.',
                    'debug_input' => [
                        'destination' => $destination,
                        'courier' => $courier,
                        'weight' => $weight,
                        'price' => $price,
                    ],
                ]];
            }

            if ($weight <= 0) {
                $weight = (int) ($config['default_weight_gram'] ?? 1000);
            }
            if (! in_array($price, self::PRICE_SORTS, true)) {
                $price = 'lowest';
            }

            $requestPayload = [
                'origin' => (int) $config['origin_city_id'],
                'destination' => $destination,
                'weight' => $weight,
                'courier' => $courier,
                'price' => $price,
            ];
            $url = rtrim((string) $config['base_url'], '/').'/calculate/'.$endpoint;

            try {
                $response = Http::asForm()
                    ->withHeaders(['key' => (string) $config['api_key'], 'Accept' => 'application/json'])
                    ->timeout(self::TIMEOUT_SECONDS)
                    ->post($url, $requestPayload);
            } catch (ConnectionException $e) {
                return ['status' => 500, 'body' => [
                    'success' => false,
                    'message' => 'Failed to connect to RajaOngkir.',
                    'curl_error' => $e->getMessage(),
                    'request_payload' => $requestPayload,
                ]];
            }

            $data = json_decode($response->body(), true);
            if (! is_array($data)) {
                return ['status' => 500, 'body' => [
                    'success' => false,
                    'message' => 'Invalid JSON response from RajaOngkir.',
                    'request_payload' => $requestPayload,
                    'raw_text' => $response->body(),
                ]];
            }

            return ['status' => 200, 'body' => [
                'success' => $response->successful(),
                'http_code' => $response->status(),
                'message' => $data['meta']['message'] ?? ($data['message'] ?? 'Response received'),
                'base_currency' => self::BASE_CURRENCY,
                'request_payload' => $requestPayload,
                'services' => $this->normalizeServices($data, $extendedShapes),
                'raw' => $data,
            ]];
        } catch (Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** Sama dengan set_exception_handler endpoint lama. */
    private function exceptionResponse(Throwable $e): array
    {
        return ['status' => 500, 'body' => [
            'success' => false,
            'message' => $e->getMessage(),
            'file' => basename($e->getFile()),
            'line' => $e->getLine(),
        ]];
    }
}
