<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Services\ShippingService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Hitung ulang ongkir (IDR) di sisi server, supaya nilai shipping_cost dari browser tidak dipercaya begitu saja.
 * Domestik: RajaOngkir (domestic-cost, price=lowest). Internasional: RajaOngkir (international-cost).
 * Label layanan harus sama dengan yang ditampilkan di checkout (lihat calculateShipping() di JS).
 * null kalau gagal / layanan tidak ditemukan. (dulu lookupShippingCostIdr() di checkout.php)
 */
final readonly class ComputeServerShippingCost
{
    public const MODE_DOMESTIC = 'domestic';

    public function __construct(
        private ShippingService $shipping,
    ) {}

    /** @param-out ?float $cheapestIdr tarif termurah kurir ini ke tujuan itu (dasar gratis ongkir) */
    public function handle(string $mode, string $destination, string $courier, string $service, int $weightGram, ?float &$cheapestIdr = null): ?float
    {
        $cheapestIdr = null;
        if ($destination === '' || $courier === '' || $service === '' || $weightGram <= 0) {
            return null;
        }

        if ($mode !== self::MODE_DOMESTIC) {
            return $this->internationalCost($destination, $courier, $service, $weightGram, $cheapestIdr);
        }

        $result = $this->shipping->calculateDomesticShippingResponse($destination, $courier, $weightGram, 'lowest');
        $body = $result['body'];
        // Hanya respons 2xx dari RajaOngkir yang dipercaya (dulu: $httpCode < 200 || >= 300 → null).
        if ($result['status'] !== 200 || ($body['success'] ?? false) !== true) {
            return null;
        }
        $rows = $body['raw']['data'] ?? null;
        if (!is_array($rows)) {
            return null;
        }

        $costs = array_filter(array_column($this->shipping->normalizeServices($body['raw']), 'cost'), static fn (float $cost): bool => $cost > 0);
        $cheapestIdr = $costs !== [] ? min($costs) : null;

        foreach ($rows as $row) {
            $label = (string) ($row['service'] ?? ($row['description'] ?? ($row['name'] ?? ($row['code'] ?? 'Service'))));
            if ($label !== $service) {
                continue;
            }
            if (isset($row['cost']) && !is_array($row['cost'])) {
                return (float) $row['cost'];
            }
            if (isset($row['cost'][0]['value'])) {
                return (float) $row['cost'][0]['value'];
            }
            if (isset($row['value'])) {
                return (float) $row['value'];
            }
        }
        return null;
    }

    /** Internasional: tarif RajaOngkir sesuai berat. */
    private function internationalCost(string $destination, string $courier, string $service, int $weightGram, ?float &$cheapestIdr): ?float
    {
        try {
            $services = $this->shipping->intlShippingServices($destination, $courier, $weightGram) ?? [];
            $cheapestIdr = $services !== [] ? (float) min(array_column($services, 'cost')) : null;
            foreach ($services as $row) {
                if ($row['service'] === $service) {
                    return (float) $row['cost'];
                }
            }
        } catch (Throwable $e) {
            Log::error('[checkout] intl shipping lookup failed: ' . $e->getMessage());
        }
        return null;
    }
}
