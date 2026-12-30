<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('nahau_login_lockouts')) {
            Schema::create('nahau_login_lockouts', function (Blueprint $table) {
                $table->id();
                $table->string('email', 191)->unique();
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestamp('locked_until')->nullable()->index();
                $table->timestamp('last_attempt_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nahau_login_lockouts');
    }
};
