<?php

declare(strict_types=1);

namespace App\Http\Payloads\Checkout;

use App\Actions\Checkout\CheckoutMode;

/**
 * Form checkout (buat order). $form berisi field yang sama persis dengan array $form lama
 * (full_name, email, phone, shipping_mode, country_code, country_name, address_line_1, address_line_2,
 * city, state, postal_code, courier_code, courier_service, shipping_cost, notes, promo_code) — semua string ter-trim.
 */
final readonly class PlaceOrderPayload
{
    /** Urutan & nama field form checkout. */
    public const FORM_FIELDS = [
        'full_name', 'email', 'phone', 'shipping_mode', 'country_code', 'country_name',
        'address_line_1', 'address_line_2', 'city', 'state', 'postal_code',
        'courier_code', 'courier_service', 'shipping_cost', 'notes', 'promo_code',
    ];

    /** @param array<string, string> $form */
    public function __construct(
        public CheckoutMode $mode,
        public array $form,
        public string $destinationId,
        public float $shippingCostIdr,
        public string $promoCode,
    ) {}

    public function field(string $key): string
    {
        return $this->form[$key] ?? '';
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->form + [
            'checkout_mode' => $this->mode->value,
            'destination_id' => $this->destinationId,
            'shipping_cost_idr' => $this->shippingCostIdr,
        ];
    }
}
