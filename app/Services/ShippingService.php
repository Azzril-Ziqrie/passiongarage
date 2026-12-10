<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Ongkir: RajaOngkir/Komerce (domestik & internasional).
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
    public const BASE_CURRENCY = 'IDR';

    private const PRICE_SORTS = ['lowest', 'highest'];

    private const DEFAULT_LIMIT = 10;

    private const MAX_INTL_LIMIT = 50;

    private const TIMEOUT_SECONDS = 30;

    /* Hemat kuota RajaOngkir: jawaban sukses disimpan dan dipakai ulang. */
    private const COST_FRESH_HOURS = 24;

    private const DESTINATION_FRESH_HOURS = 720;

    /** Cadangan kalau API gagal / kuota habis: jawaban lama masih boleh dipakai sampai umur ini. */
    private const STALE_DAYS = 7;

    /** Nama negara versi RajaOngkir yang berbeda dari daftar toko. */
    private const RAJAONGKIR_COUNTRY_NAMES = [
        'US' => 'United States of America',
        'GB' => 'Great Britain (Inggris)',
        'KR' => 'Korea (rep)',
        'BN' => 'Brunei Darussalam',
        'HK' => 'Hongkong',
    ];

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

    /* ── Internasional (tarif RajaOngkir; daftar negara lokal supaya kode ISO tetap tersimpan) ── */

    /** Kurir yang ongkirnya tidak dihitung di checkout: admin menagih lewat invoice (/admin/payments). */
    public const BILLED_LATER_COURIER = 'dhl';

    public const BILLED_LATER_LABEL = 'Billed later by invoice';

    /** Kurir internasional di checkout (kode => label). POS dihitung RajaOngkir, DHL ditagih belakangan. */
    public function intlCouriers(): array
    {
        return ['pos' => 'POS Indonesia', self::BILLED_LATER_COURIER => 'DHL'];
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
     * Layanan & tarif (IDR) ke satu negara dari RajaOngkir. Null kalau negara/kurir tidak valid
     * atau RajaOngkir tidak punya tarifnya. Tidak ada tarif cadangan.
     */
    public function intlShippingServices(string $countryCode, string $courier, int $weightGram): ?array
    {
        $courier = strtolower(trim($courier));
        $country = $this->intlFindCountry($countryCode);
        if (! isset($this->intlCouriers()[$courier]) || $country === null || $weightGram <= 0) {
            return null;
        }
        if ($courier === self::BILLED_LATER_COURIER) {
            return [[
                'service' => 'DHL', 'code' => $courier, 'description' => '', 'cost' => 0.0,
                'currency' => self::BASE_CURRENCY, 'etd' => '', 'billed_later' => true,
            ]];
        }

        $destinationId = $this->rajaOngkirCountryId(self::RAJAONGKIR_COUNTRY_NAMES[$country['code']] ?? $country['name']);
        if ($destinationId === null) {
            return null;
        }

        $result = $this->costResponse('international-cost', $destinationId, $courier, $weightGram, 'lowest', true);
        if ($result['status'] !== 200 || ($result['body']['success'] ?? false) !== true) {
            return null;
        }

        $services = [];
        foreach ($result['body']['services'] as $row) {
            $currency = strtoupper((string) ($row['raw_row']['currency'] ?? self::BASE_CURRENCY));
            $cost = match ($currency) {
                self::BASE_CURRENCY, '' => (float) $row['cost'],
                'USD' => (float) $this->currency->convertToIdr((float) $row['cost']),
                default => 0.0,
            };
            if ($cost <= 0) {
                continue;
            }
            $services[] = [
                'service' => (string) $row['service'],
                'code' => $courier,
                'description' => (string) ($row['description'] ?? ''),
                'cost' => $cost,
                'currency' => self::BASE_CURRENCY,
                'etd' => $row['etd'],
            ];
        }

        // RajaOngkir kadang mengirim baris yang sama dua kali (JNE internasional).
        $services = array_values(array_unique($services, SORT_REGULAR));

        return $services !== [] ? $services : null;
    }

    /** RajaOngkir memakai ID negaranya sendiri; dicari lewat nama lalu disimpan di cache. */
    private function rajaOngkirCountryId(string $name): ?string
    {
        $key = 'rajaongkir.country.'.md5($name);
        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached;
        }

        $result = $this->destinationsResponse('international-destination', $name, self::MAX_INTL_LIMIT, 0);
        $rows = $result['body']['raw']['data'] ?? null;
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (strcasecmp(trim((string) ($row['country_name'] ?? '')), $name) === 0) {
                $id = (string) ($row['country_id'] ?? '');
                if ($id !== '') {
                    Cache::put($key, $id, now()->addDays(30));

                    return $id;
                }
            }
        }
        Log::warning("[shipping] RajaOngkir has no destination matching country '{$name}'.");

        return null;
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
            return $this->exceptionResponse($e);
        }

        return ['status' => 200, 'body' => [
            'success' => true,
            'http_code' => 200,
            'message' => 'OK',
            'raw' => ['data' => $countries],
        ]];
    }

    /** POST /config/calculate-intl-shipping.php (destination = kode ISO, courier, weight) */
    public function calculateIntlShippingResponse(string $destination, string $courier, int $weight): array
    {
        $destination = trim($destination);
        $courier = trim($courier);
        if ($destination === '' || $courier === '') {
            return ['status' => 422, 'body' => ['success' => false, 'message' => 'Destination and courier are required.']];
        }
        try {
            $services = $this->intlShippingServices($destination, $courier, $weight > 0 ? $weight : (int) ($this->config()['default_weight_gram'] ?? 1000));
        } catch (Throwable $e) {
            return $this->exceptionResponse($e);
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
        return $this->remember(
            [$endpoint, mb_strtolower(trim($search)), $limit, $offset],
            self::DESTINATION_FRESH_HOURS,
            fn (): array => $this->fetchDestinations($endpoint, $search, $limit, $offset),
        );
    }

    private function costResponse(string $endpoint, string $destination, string $courier, int $weight, string $price, bool $extendedShapes): array
    {
        $config = $this->config();

        return $this->remember(
            [$endpoint, $config['origin_city_id'], $config['intl_origin_id'], trim($destination), strtolower(trim($courier)), $weight, trim($price), $extendedShapes],
            self::COST_FRESH_HOURS,
            fn (): array => $this->fetchCost($endpoint, $destination, $courier, $weight, $price, $extendedShapes),
        );
    }

    /**
     * @param list<mixed> $keyParts
     * @param callable(): array{status: int, body: array<string, mixed>} $fetch
     */
    private function remember(array $keyParts, int $freshHours, callable $fetch): array
    {
        $key = 'rajaongkir.'.md5((string) json_encode($keyParts));
        $saved = Cache::get($key);
        if ($saved !== null && $saved['fresh_until'] > now()->getTimestamp()) {
            return $saved['result'];
        }

        $result = $fetch();
        if ($result['status'] === 200 && ($result['body']['success'] ?? false) === true) {
            Cache::put(
                $key,
                ['result' => $result, 'fresh_until' => now()->addHours($freshHours)->getTimestamp()],
                now()->addHours($freshHours)->addDays(self::STALE_DAYS),
            );

            return $result;
        }

        return $saved['result'] ?? $result;
    }

    private function fetchDestinations(string $endpoint, string $search, int $limit, int $offset): array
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
                ]];
            }

            $data = json_decode($response->body(), true);
            if (! is_array($data)) {
                return ['status' => 500, 'body' => [
                    'success' => false,
                    'message' => 'Invalid JSON response from RajaOngkir.',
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

    private function fetchCost(string $endpoint, string $destination, string $courier, int $weight, string $price, bool $extendedShapes): array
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
                'origin' => (int) $config[$endpoint === 'international-cost' ? 'intl_origin_id' : 'origin_city_id'],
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
                ]];
            }

            $data = json_decode($response->body(), true);
            if (! is_array($data)) {
                return ['status' => 500, 'body' => [
                    'success' => false,
                    'message' => 'Invalid JSON response from RajaOngkir.',
                ]];
            }

            return ['status' => 200, 'body' => [
                'success' => $response->successful(),
                'http_code' => $response->status(),
                'message' => $data['meta']['message'] ?? ($data['message'] ?? 'Response received'),
                'base_currency' => self::BASE_CURRENCY,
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
        report($e);

        return ['status' => 500, 'body' => [
            'success' => false,
            'message' => 'Shipping service is unavailable. Please try again.',
        ]];
    }
}
