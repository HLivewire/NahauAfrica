<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pending_registrations')) {
            Schema::create('pending_registrations', function (Blueprint $table) {
                $table->id();
                $table->string('email', 191)->unique();
                $table->string('first_name', 100);
                $table->string('last_name', 100);
                $table->string('password');
                $table->string('code_hash');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('last_sent_at')->nullable();
                $table->timestamps();

                $table->index('expires_at');
            });
        }

        if (Schema::hasTable('maanusers') && ! Schema::hasColumn('maanusers', 'email_verified_at')) {
            Schema::table('maanusers', function (Blueprint $table) {
                $table->timestamp('email_verified_at')->nullable()->after('email');
            });

            // Existing accounts created prior to email OTP verification remain verified.
            DB::table('maanusers')
                ->whereNull('email_verified_at')
                ->update(['email_verified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_registrations');

        if (Schema::hasTable('maanusers') && Schema::hasColumn('maanusers', 'email_verified_at')) {
            Schema::table('maanusers', function (Blueprint $table) {
                $table->dropColumn('email_verified_at');
            });
        }
    }
};
