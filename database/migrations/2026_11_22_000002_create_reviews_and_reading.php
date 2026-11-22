<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nahau_reviews', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('news_id')->index();      // stories and hero stories are both news rows
            $t->unsignedBigInteger('maanuser_id')->index();
            $t->unsignedTinyInteger('stars');                // 1..5
            $t->string('body', 1000)->nullable();
            $t->boolean('hidden')->default(false);
            $t->timestamps();
            $t->unique(['news_id', 'maanuser_id']);
        });
        Schema::create('nahau_reading', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('news_id')->index();
            $t->string('visitor', 40);
            $t->unsignedTinyInteger('progress')->default(0);  // furthest scroll point, 0..100
            $t->timestamp('started_at')->nullable();
            $t->timestamp('last_seen_at')->nullable()->index();
            $t->unique(['news_id', 'visitor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nahau_reading');
        Schema::dropIfExists('nahau_reviews');
    }
};
