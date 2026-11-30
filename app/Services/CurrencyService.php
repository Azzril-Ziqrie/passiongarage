<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Toko ini hanya memakai SATU mata uang: USD. (dulu includes/currency_helper.php)
 *
 * Kurs diambil otomatis dari exchangerate-api.com (EXCHANGERATE_API_KEY), di-cache 6 jam (Laravel Cache).
 * Harga produk disimpan di products.price_usd. Kalau price_usd sebuah produk masih 0,
 * harganya dihitung dari kolom lama price_idr memakai kurs di bawah. Biaya kurir (RajaOngkir)
 * dan gateway pembayaran Indonesia (Kasera) bekerja dalam IDR, jadi nominalnya dikonversi
 * lewat convertFromIdr() / convertToIdr() dengan kurs yang sama. Kurs cadangan bisa diatur di
 * config('passion.usd_rate_from_idr') (dulu define('USD_RATE_FROM_IDR', 16000)).
 *
 * Didaftarkan sebagai singleton supaya kurs hanya dihitung sekali per request.
 */
final class CurrencyService
{
    public const BASE_CURRENCY = 'USD';

    public const BASE_DECIMALS = 2;

    /** Mata uang tanpa desimal untuk tampilan. */
    public const ZERO_DECIMAL = ['IDR', 'JPY', 'KRW', 'VND', 'CLP', 'HUF', 'ISK', 'UGX', 'XAF', 'XOF', 'PYG', 'RWF', 'KMF', 'DJF', 'GNF', 'VUV', 'XPF'];

    private ?float $rate = null;

    /** @var array<string,float>|null|false false = belum dimuat */
    private array|null|false $rates = false;

    /**
     * Berapa IDR untuk 1 USD: kurs live (exchangeRates), kalau tidak tersedia pakai
     * config passion.usd_rate_from_idr, kalau tidak ada juga 16000.
     */
    public function rateFromIdr(): float
    {
        if ($this->rate !== null) {
            return $this->rate;
        }

        $live = (float) ($this->exchangeRates()['IDR'] ?? 0);
        if ($live > 0) {
            return $this->rate = $live;
        }

        $configured = (float) config('passion.usd_rate_from_idr', 0);

        return $this->rate = $configured > 0 ? $configured : 16000.0;
    }

    /** Konversi nominal IDR (ongkir kurir, harga lama) ke USD. */
    public function convertFromIdr(float $amountIdr): float
    {
        return round($amountIdr / $this->rateFromIdr(), self::BASE_DECIMALS);
    }

    /** Konversi nominal USD ke IDR (hanya untuk gateway pembayaran yang menagih dalam rupiah). */
    public function convertToIdr(float $amountUsd): float
    {
        return round($amountUsd * $this->rateFromIdr());
    }

    /**
     * Format nominal dalam USD. Kode mata uang lain dipakai hanya untuk menampilkan order lama
     * (sebelum toko dijadikan USD saja) apa adanya: IDR sebagai rupiah, SGD/MYR dengan kode di depan.
     */
    public function formatMoney(float $amount, string $currency = self::BASE_CURRENCY): string
    {
        $code = strtoupper(trim($currency));
        if ($code === 'IDR') {
            return 'RP '.number_format($amount, 0, ',', '.');
        }
        if ($code !== '' && $code !== self::BASE_CURRENCY) {
            return $code.' '.number_format($amount, 2, '.', ',');
        }

        return '$'.number_format($amount, self::BASE_DECIMALS, '.', ',');
    }

    /** Mata uang sebuah order: 'IDR' hanya untuk order lama, selain itu selalu USD. */
    public function orderCurrency(array|object $order): string
    {
        $order = dd_row($order);

        return strtoupper(trim((string) ($order['currency'] ?? ''))) === 'IDR' ? 'IDR' : self::BASE_CURRENCY;
    }

    /** Harga dasar produk dalam USD; kalau price_usd kosong (0), dikonversi dari price_idr lama. */
    public function productBasePrice(array|object $product): float
    {
        $product = dd_row($product);
        $direct = (float) ($product['price_usd'] ?? 0);
        if ($direct > 0) {
            return $direct;
        }

        return $this->convertFromIdr((float) ($product['price_idr'] ?? 0));
    }

    /* ─────────────────────────────────────────────────────────────────────────────
     * Mata uang TAMPILAN (estimasi). Tagihan/order tetap USD; ini hanya memperlihatkan
     * perkiraan harga dalam mata uang lokal pengunjung memakai kurs exchangerate-api.com.
     * ──────────────────────────────────────────────────────────────────────────── */

    /**
     * Semua kurs USD→X dari exchangerate-api.com (latest/USD), di-cache 6 jam. Gagal → pakai cache lama.
     *
     * @return array<string,float>|null null kalau belum ada API key / belum pernah berhasil
     */
    public function exchangeRates(): ?array
    {
        if ($this->rates !== false) {
            return $this->rates;
        }
        $this->rates = null;

        $key = trim((string) config('passion.exchangerate_api_key', ''));
        if ($key === '') {
            return $this->rates;
        }

        // Cache menyimpan ['t' => waktu simpan, 'rates' => [...]] tanpa kedaluwarsa (pengganti file temp + filemtime).
        $cacheKey = 'dd-rates-usd-'.md5($key);
        $cached = Cache::get($cacheKey);
        $data = is_array($cached) && is_array($cached['rates'] ?? null) ? $cached['rates'] : null;
        $age = is_array($cached) ? time() - (int) ($cached['t'] ?? 0) : PHP_INT_MAX;
        if (is_array($data) && $data && $age < 21600) {
            return $this->rates = $data;
        }

        try {
            $res = Http::timeout(5)->connectTimeout(3)
                ->get('https://v6.exchangerate-api.com/v6/'.rawurlencode($key).'/latest/USD');
            $json = $res->status() === 200 ? json_decode($res->body(), true) : null;
            if (is_array($json) && ($json['result'] ?? '') === 'success' && is_array($json['conversion_rates'] ?? null)) {
                Cache::forever($cacheKey, ['t' => time(), 'rates' => $json['conversion_rates']]);

                return $this->rates = $json['conversion_rates'];
            }
        } catch (Throwable $e) {
            Log::error('[currency] rates failed: '.$e->getMessage());
        }
        if (is_array($data) && $data) {
            Cache::forever($cacheKey, ['t' => time(), 'rates' => $data]); // = @touch($cache)

            return $this->rates = $data;
        }

        return $this->rates;
    }

    /** Mata uang tampilan pengunjung (kode 3 huruf); USD kalau belum memilih / kurs tak tersedia. */
    public function displayCurrency(): string
    {
        $code = strtoupper((string) (session('display_currency') ?? self::BASE_CURRENCY));
        if ($code === self::BASE_CURRENCY) {
            return $code;
        }
        $rates = $this->exchangeRates();

        return ($rates && ! empty($rates[$code]) && (float) $rates[$code] > 0) ? $code : self::BASE_CURRENCY;
    }

    /** @return array{code:string,rate:float,decimals:int} */
    public function displayInfo(): array
    {
        $code = $this->displayCurrency();
        $rate = $code === self::BASE_CURRENCY ? 1.0 : (float) ($this->exchangeRates()[$code] ?? 1.0);

        return ['code' => $code, 'rate' => $rate, 'decimals' => in_array($code, self::ZERO_DECIMAL, true) ? 0 : 2];
    }

    /** Harga USD → teks untuk ditampilkan di toko (perkiraan bila bukan USD). */
    public function formatDisplay(float $usd): string
    {
        $d = $this->displayInfo();
        if ($d['code'] === self::BASE_CURRENCY) {
            return $this->formatMoney($usd);
        }
        $v = round($usd * $d['rate'], $d['decimals']);

        return $d['code'].' '.number_format($v, $d['decimals'], '.', ',');
    }

    /** Snippet JS: window.ddFormatDisplay(usd) — sama dengan formatDisplay() PHP. */
    public function displayJs(): string
    {
        return 'window.DD_DISPLAY='.json_encode($this->displayInfo()).';'
            .'window.ddFormatDisplay=function(a){a=parseFloat(a);if(!isFinite(a))a=0;var d=window.DD_DISPLAY;'
            .'var v=d.code==="USD"?a:Math.round(a*d.rate*Math.pow(10,d.decimals))/Math.pow(10,d.decimals);'
            .'var t=v.toFixed(d.decimals).replace(/\B(?=(\d{3})+(?!\d))/g,",");'
            .'return d.code==="USD"?"$"+t:d.code+" "+t;};';
    }

    /** IP pengunjung (publik) atau null, mis. localhost / jaringan privat. */
    public function clientIp(): ?string
    {
        $server = request()->server;
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $h) {
            $value = $server->get($h);
            if (empty($value)) {
                continue;
            }
            $ip = trim(explode(',', (string) $value)[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }

        return null;
    }

    /** Kode negara (ISO-2) → mata uang lokal, untuk negara yang umum. */
    public function countryCurrencyMap(): array
    {
        $m = [
            'ID' => 'IDR', 'MY' => 'MYR', 'SG' => 'SGD', 'TH' => 'THB', 'VN' => 'VND', 'PH' => 'PHP', 'BN' => 'BND', 'KH' => 'KHR', 'LA' => 'LAK', 'MM' => 'MMK',
            'JP' => 'JPY', 'KR' => 'KRW', 'CN' => 'CNY', 'HK' => 'HKD', 'TW' => 'TWD', 'IN' => 'INR', 'PK' => 'PKR', 'BD' => 'BDT', 'LK' => 'LKR', 'NP' => 'NPR',
            'AU' => 'AUD', 'NZ' => 'NZD', 'GB' => 'GBP', 'CH' => 'CHF', 'NO' => 'NOK', 'SE' => 'SEK', 'DK' => 'DKK', 'PL' => 'PLN', 'CZ' => 'CZK', 'HU' => 'HUF',
            'RO' => 'RON', 'TR' => 'TRY', 'RU' => 'RUB', 'UA' => 'UAH', 'IL' => 'ILS', 'SA' => 'SAR', 'AE' => 'AED', 'QA' => 'QAR', 'KW' => 'KWD', 'EG' => 'EGP',
            'ZA' => 'ZAR', 'NG' => 'NGN', 'KE' => 'KES', 'MA' => 'MAD', 'CA' => 'CAD', 'MX' => 'MXN', 'BR' => 'BRL', 'AR' => 'ARS', 'CL' => 'CLP', 'CO' => 'COP',
            'PE' => 'PEN', 'US' => 'USD',
        ];
        foreach (['AT', 'BE', 'CY', 'DE', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PT', 'SI', 'SK'] as $c) {
            $m[$c] = 'EUR';
        }

        return $m;
    }

    /**
     * Negara & mata uang lokal pengunjung dari IP (ipwho.is), dicari sekali per sesi (session key 'dd_geo').
     *
     * @return array{country:string,country_code:string,currency:string}|null
     */
    public function detectVisitorCurrency(): ?array
    {
        if (session()->has('dd_geo')) {
            return session('dd_geo') ?: null;
        }
        $geo = null;
        $ip = $this->clientIp();
        if ($ip !== null) {
            try {
                $res = Http::timeout(3)->connectTimeout(2)
                    ->get('https://ipwho.is/'.rawurlencode($ip).'?fields=success,country,country_code');
                $j = json_decode($res->body(), true);
                if (is_array($j) && ! empty($j['success']) && ! empty($j['country_code'])) {
                    $cc = strtoupper((string) $j['country_code']);
                    $cur = $this->countryCurrencyMap()[$cc] ?? '';
                    if ($cur !== '') {
                        $geo = ['country' => (string) ($j['country'] ?? $cc), 'country_code' => $cc, 'currency' => $cur];
                    }
                }
            } catch (Throwable $e) {
                Log::error('[currency] geo lookup failed: '.$e->getMessage());
            }
        }
        session(['dd_geo' => $geo ?: []]);

        return $geo;
    }

    /**
     * Data untuk pop-up mata uang (partials.currency_gate): saran berdasarkan IP + daftar mata uang lain.
     * (dulu currencyGateModel() di index.php)
     *
     * @return array{suggest: ?array, options: string[]}
     */
    public function gateModel(): array
    {
        $suggest = null;
        $options = [];
        $rates = $this->exchangeRates();
        $geo = $this->detectVisitorCurrency();

        if ($geo && $geo['currency'] !== 'USD' && $rates && ! empty($rates[$geo['currency']])) {
            $suggest = $geo + ['rate' => (float) $rates[$geo['currency']]];
        }
        if ($rates) {
            $codes = array_unique(array_values($this->countryCurrencyMap()));
            sort($codes);
            foreach ($codes as $code) {
                if ($code !== 'USD' && ! empty($rates[$code]) && (! $suggest || $code !== $suggest['currency'])) {
                    $options[] = $code;
                }
            }
        }

        return ['suggest' => $suggest, 'options' => $options];
    }
}
