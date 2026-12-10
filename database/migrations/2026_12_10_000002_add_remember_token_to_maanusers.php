<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('maanusers') && ! Schema::hasColumn('maanusers', 'remember_token')) {
            Schema::table('maanusers', function (Blueprint $table) {
                $table->rememberToken()->after('password');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('maanusers') && Schema::hasColumn('maanusers', 'remember_token')) {
            Schema::table('maanusers', function (Blueprint $table) {
                $table->dropColumn('remember_token');
            });
        }
    }
};
