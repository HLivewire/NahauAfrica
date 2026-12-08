<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('nahau_chapter_translations')) {
            Schema::create('nahau_chapter_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('news_id')->index();
                $table->string('language', 12)->index();
                $table->string('title', 255);
                $table->longText('description');
                $table->text('summary')->nullable();
                $table->string('status', 20)->default('draft')->index(); // draft | published
                $table->unsignedBigInteger('translator_id')->nullable()->index();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->unique(['news_id', 'language'], 'nahau_ch_trans_news_lang_unique');
            });
        }

        if (! Schema::hasTable('nahau_chapter_audios')) {
            Schema::create('nahau_chapter_audios', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('news_id')->index();
                $table->string('language', 12)->index();
                $table->string('audio_path', 255);
                $table->decimal('duration_seconds', 8, 2)->default(0);
                $table->longText('cues_json')->nullable();
                $table->string('source_hash', 64)->nullable();
                $table->string('status', 20)->default('draft')->index(); // draft | published
                $table->unsignedBigInteger('generated_by')->nullable()->index();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->unique(['news_id', 'language'], 'nahau_ch_audio_news_lang_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nahau_chapter_audios');
        Schema::dropIfExists('nahau_chapter_translations');
    }
};
