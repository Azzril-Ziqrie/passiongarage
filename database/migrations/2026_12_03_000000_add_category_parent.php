<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Kategori bertingkat (categories.parent_id) + section PGMerch dan Vintage. Idempotent. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('categories', 'parent_id')) {
            DB::statement('ALTER TABLE `categories` ADD COLUMN `parent_id` INT(10) UNSIGNED NULL AFTER `id`, ADD INDEX `idx_categories_parent` (`parent_id`)');
        }
        foreach (['pgmerch' => 'PGMerch', 'vintage' => 'Vintage'] as $slug => $name) {
            if (!DB::table('categories')->where('slug', $slug)->exists()) {
                DB::table('categories')->insert(['name' => $name, 'slug' => $slug, 'has_size' => 1]);
            }
        }
    }

    public function down(): void
    {
        // Sengaja kosong: kolom berisi data.
    }
};
