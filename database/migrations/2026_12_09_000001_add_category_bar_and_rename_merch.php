<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** categories.show_in_bar: kategori di bar bawah banner beranda (diatur dari dashboard); PGMerch → Merch. Idempotent. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('categories', 'show_in_bar')) {
            DB::statement('ALTER TABLE `categories` ADD COLUMN `show_in_bar` TINYINT(1) NOT NULL DEFAULT 0 AFTER `nav_section`');
            DB::table('categories')->whereIn('slug', ['glasses', 'tops', 'bottoms'])->update(['show_in_bar' => 1]);
        }
        DB::table('categories')->where('slug', 'pgmerch')->where('name', 'PGMerch')->update(['name' => 'Merch']);
    }

    public function down(): void
    {
        // Sengaja kosong: kolom berisi pengaturan admin.
    }
};
