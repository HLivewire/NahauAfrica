<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('nahau_subscribers') && Schema::hasColumn('nahau_subscribers', 'language')) {
            try {
                DB::statement("ALTER TABLE `nahau_subscribers` MODIFY `language` VARCHAR(12) NOT NULL DEFAULT 'both'");
            } catch (\Throwable $e) {
                // SQLite or alternate driver fallback
            }
        }
    }

    public function down(): void
    {
        // Safe non-destructive rollback
    }
};
