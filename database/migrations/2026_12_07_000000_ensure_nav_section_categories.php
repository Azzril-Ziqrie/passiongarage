<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Pastikan section navbar PGMerch dan Vintage ada (mis. database dibuat dari dump struktur saja). Idempotent. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['pgmerch' => 'PGMerch', 'vintage' => 'Vintage'] as $slug => $name) {
            if (!DB::table('categories')->where('slug', $slug)->exists()) {
                DB::table('categories')->insert(['name' => $name, 'slug' => $slug, 'has_size' => 1]);
            }
        }
    }

    public function down(): void
    {
        // Sengaja kosong: kategori bisa sudah berisi produk.
    }
};
