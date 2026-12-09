<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** categories.sort_order: urutan kategori/section di navbar (diatur dari dashboard Navbar). Idempotent. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('categories', 'sort_order')) {
            DB::statement('ALTER TABLE `categories` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0 AFTER `show_in_bar`');
            // Urutan awal = urutan id (perilaku lama), lalu Merch di depan Vintage.
            DB::statement('UPDATE `categories` SET `sort_order` = `id` + 10');
            DB::table('categories')->where('slug', 'pgmerch')->update(['sort_order' => 1]);
            DB::table('categories')->where('slug', 'vintage')->update(['sort_order' => 2]);
        }
    }

    public function down(): void
    {
        // Sengaja kosong: kolom berisi pengaturan admin.
    }
};
