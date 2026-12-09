<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('nahau_translator_notifications_seen')) {
            Schema::create('nahau_translator_notifications_seen', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('news_id')->index();
                $table->timestamp('cleared_at')->useCurrent();
                $table->timestamps();

                $table->unique(['user_id', 'news_id'], 'nahau_tr_notif_user_news_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nahau_translator_notifications_seen');
    }
};
