<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Versi PHP native menambah kolom-kolom ini saat runtime (ALTER TABLE di tengah request).
 * Di Laravel semuanya dipastikan ada lewat migrasi ini, jadi kode aplikasi tidak perlu cek kolom lagi.
 * Idempotent: kolom yang sudah ada dilewati.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->addColumns('orders', [
            'promo_code'            => 'VARCHAR(32) NULL',
            'discount_amount'       => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
            'kasera_payment_method' => 'VARCHAR(40) NULL',
            'kasera_payment_data'   => 'MEDIUMTEXT NULL',
            'payer_name'            => 'VARCHAR(150) DEFAULT NULL',
            'payer_email'           => 'VARCHAR(150) DEFAULT NULL',
            'payer_phone'           => 'VARCHAR(50) DEFAULT NULL',
        ]);

        $this->addColumns('products', [
            'price_usd'   => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
            'is_new'      => 'TINYINT(1) NOT NULL DEFAULT 0',
            'weight_gram' => 'INT(11) NOT NULL DEFAULT 1000',
        ]);

        $this->addColumns('categories', ['has_size' => 'TINYINT(1) DEFAULT 0']);
        $this->addColumns('product_images', ["color_name" => "VARCHAR(60) NOT NULL DEFAULT '' AFTER image_path"]);
        $this->addColumns('custom_payments', [
            'payer_name'  => 'VARCHAR(150) NULL',
            'payer_email' => 'VARCHAR(150) NULL',
            'payer_phone' => 'VARCHAR(50) NULL',
        ]);
        $this->addColumns('hero_slides', ['image_mobile' => 'VARCHAR(500) DEFAULT NULL']);

        $this->addVariantColumns();
    }

    public function down(): void
    {
        // Sengaja kosong: kolom berisi data.
    }

    /** @param array<string,string> $columns nama kolom => definisi SQL */
    private function addColumns(string $table, array $columns): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }
        foreach ($columns as $column => $definition) {
            if (!Schema::hasColumn($table, $column)) {
                DB::statement("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            }
        }
    }

    /** Warna per varian: color_name / color_hex + unique (product_id, size_id, color_name). */
    private function addVariantColumns(): void
    {
        if (Schema::hasColumn('product_sizes', 'color_name')) {
            return;
        }

        $oldIndex = null;
        $indexes = [];
        foreach (DB::select('SHOW INDEX FROM product_sizes') as $row) {
            if ((int) $row->Non_unique === 0 && $row->Key_name !== 'PRIMARY') {
                $indexes[$row->Key_name][(int) $row->Seq_in_index] = $row->Column_name;
            }
        }
        foreach ($indexes as $name => $cols) {
            ksort($cols);
            if (array_values($cols) === ['product_id', 'size_id']) {
                $oldIndex = $name;
            }
        }

        // Satu ALTER, karena indeks lama juga dipakai foreign key product_id.
        DB::statement(
            "ALTER TABLE product_sizes
             ADD COLUMN color_name VARCHAR(60) NOT NULL DEFAULT '' AFTER size_id,
             ADD COLUMN color_hex VARCHAR(7) NULL AFTER color_name"
            . ($oldIndex !== null ? ', DROP INDEX `' . str_replace('`', '', $oldIndex) . '`' : '')
            . ', ADD UNIQUE KEY unique_product_variant (product_id, size_id, color_name)'
        );
    }
};
