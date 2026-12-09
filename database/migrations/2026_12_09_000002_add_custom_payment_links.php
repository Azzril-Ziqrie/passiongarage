<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * custom_payments: link pembayaran publik (/pay/PAY-XXXX). shipping_method: dhl (internasional, PayPal USD)
 * atau paxel (lokal, Kasera IDR). Kolom kasera_* menyimpan transaksi Kasera. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('custom_payments')) {
            return;
        }
        $columns = [
            'shipping_method'          => "VARCHAR(10) NOT NULL DEFAULT 'dhl'",
            'amount_idr'               => 'BIGINT NULL',
            'payment_provider'         => 'VARCHAR(30) NULL',
            'kasera_payment_request_id' => 'VARCHAR(64) NULL',
            'kasera_checkout_url'      => 'VARCHAR(500) NULL',
            'link_sent_at'             => 'DATETIME NULL',
        ];
        foreach ($columns as $column => $definition) {
            if (!Schema::hasColumn('custom_payments', $column)) {
                DB::statement("ALTER TABLE `custom_payments` ADD COLUMN `{$column}` {$definition}");
            }
        }
    }

    public function down(): void
    {
        // Sengaja kosong: kolom berisi data.
    }
};
