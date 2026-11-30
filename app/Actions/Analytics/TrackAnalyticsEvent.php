<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Services\CurrencyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Analytics sederhana milik sendiri: satu baris per kejadian di analytics_events. (dulu analyticsTrack() dkk.)
 *
 * Pengunjung = sesi (id acak di session 'sd_vid'), tanpa cookie tambahan dan tanpa menyimpan IP.
 * Layout storefront memanggil ini otomatis untuk 'pageview' / 'product_view'; add-to-cart memanggil
 * handle(self::EVENT_ADD_TO_CART, …). Gagal diam-diam: analytics tidak boleh merusak halaman.
 */
final readonly class TrackAnalyticsEvent
{
    public const EVENT_PAGEVIEW = 'pageview';

    public const EVENT_PRODUCT_VIEW = 'product_view';

    public const EVENT_ADD_TO_CART = 'add_to_cart';

    public const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|fetch|monitor|curl|wget|python|httpclient|headless|lighthouse/i';

    private const LABEL_MAX_LENGTH = 150;

    private const UNKNOWN_CF_COUNTRY = 'XX';

    public function __construct(
        private CurrencyService $currency,
    ) {}

    /** event: 'pageview' | 'product_view' | 'add_to_cart'. */
    public function handle(string $event, string $label = '', ?int $productId = null): void
    {
        if (! request()->hasSession() || $this->isBot()) {
            return;
        }
        try {
            DB::table('analytics_events')->insert([
                'visitor_id' => $this->visitorId(),
                'event' => $event,
                'label' => mb_substr($label, 0, self::LABEL_MAX_LENGTH),
                'product_id' => $productId,
                'country_code' => $this->countryCode(),
            ]);
        } catch (Throwable $e) {
            Log::error('[analytics] track failed: '.$e->getMessage());
        }
    }

    public function isBot(): bool
    {
        $agent = (string) request()->userAgent();

        return $agent === '' || preg_match(self::BOT_PATTERN, $agent) === 1
            || request()->isMethod('HEAD');
    }

    public function visitorId(): string
    {
        if (empty(session('sd_vid'))) {
            session(['sd_vid' => bin2hex(random_bytes(8))]);
        }

        return (string) session('sd_vid');
    }

    /** Kode negara ISO-2 pengunjung ('' bila tidak diketahui): header Cloudflare dulu, lalu lookup IP (tersimpan di sesi). */
    public function countryCode(): string
    {
        $cf = strtoupper((string) request()->header('CF-IPCountry', ''));
        if (preg_match('/^[A-Z]{2}$/', $cf) === 1 && $cf !== self::UNKNOWN_CF_COUNTRY) {
            return $cf;
        }
        $geo = $this->currency->detectVisitorCurrency();

        return $geo ? strtoupper((string) ($geo['country_code'] ?? '')) : '';
    }
}
