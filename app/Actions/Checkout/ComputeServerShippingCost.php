<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Services\ShippingService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Hitung ulang ongkir (IDR) di sisi server, supaya nilai shipping_cost dari browser tidak dipercaya begitu saja.
 * Domestik: RajaOngkir (domestic-cost, price=lowest). Internasional: tarif flat ShippingService.
 * Label layanan harus sama dengan yang ditampilkan di checkout (lihat calculateShipping() di JS).
 * null kalau gagal / layanan tidak ditemukan. (dulu lookupShippingCostIdr() di checkout.php)
 */
final readonly class ComputeServerShippingCost
{
    public const MODE_DOMESTIC = 'domestic';

    public function __construct(
        private ShippingService $shipping,
    ) {}

    public function handle(string $mode, string $destination, string $courier, string $service, int $weightGram): ?float
    {
        if ($destination === '' || $courier === '' || $service === '' || $weightGram <= 0) {
            return null;
        }

        if ($mode !== self::MODE_DOMESTIC) {
            return $this->internationalCost($destination, $courier, $service);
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

    /** Internasional: tarif flat, tidak bergantung berat. */
    private function internationalCost(string $destination, string $courier, string $service): ?float
    {
        try {
            foreach ($this->shipping->intlShippingServices($destination, $courier) ?? [] as $row) {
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
