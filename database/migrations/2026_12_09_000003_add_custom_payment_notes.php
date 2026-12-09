<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** custom_payments.notes: keterangan invoice (tujuan, berat, catatan) yang tampil di halaman /pay. Idempotent. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('custom_payments') && !Schema::hasColumn('custom_payments', 'notes')) {
            DB::statement('ALTER TABLE `custom_payments` ADD COLUMN `notes` TEXT NULL');
        }
    }

    public function down(): void
    {
        // Sengaja kosong: kolom berisi data.
    }
};
