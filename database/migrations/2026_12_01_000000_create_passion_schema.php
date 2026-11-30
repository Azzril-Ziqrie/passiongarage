<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Skema toko PassionGarage (sama persis dengan database versi PHP native).
 * Semua CREATE TABLE memakai IF NOT EXISTS, jadi aman dijalankan di database produksi yang sudah berisi data.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sql = file_get_contents(database_path('schema/passion.sql'));

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $statement) {
                DB::statement(rtrim($statement, ';'));
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    public function down(): void
    {
        // Sengaja kosong: tabel berisi data toko, tidak dihapus lewat rollback.
    }
};
