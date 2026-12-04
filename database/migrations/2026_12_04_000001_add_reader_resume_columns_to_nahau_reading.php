<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('nahau_reading')) {
            return;
        }

        Schema::table('nahau_reading', function (Blueprint $t) {
            if (! Schema::hasColumn('nahau_reading', 'maanuser_id')) {
                $t->unsignedBigInteger('maanuser_id')->nullable()->after('news_id')->index();
            }
            if (! Schema::hasColumn('nahau_reading', 'last_progress')) {
                $t->unsignedTinyInteger('last_progress')->default(0)->after('progress');
            }
            if (! Schema::hasColumn('nahau_reading', 'dismissed_at')) {
                $t->timestamp('dismissed_at')->nullable()->after('last_seen_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('nahau_reading')) {
            return;
        }

        Schema::table('nahau_reading', function (Blueprint $t) {
            foreach (['dismissed_at', 'last_progress', 'maanuser_id'] as $col) {
                if (Schema::hasColumn('nahau_reading', $col)) {
                    $t->dropColumn($col);
                }
            }
        });
    }
};
