<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('nahau_chapter_translations')) {
            Schema::table('nahau_chapter_translations', function (Blueprint $table) {
                if (! Schema::hasColumn('nahau_chapter_translations', 'admin_hidden')) {
                    $table->boolean('admin_hidden')->default(false)->after('status');
                }
                if (! Schema::hasColumn('nahau_chapter_translations', 'admin_hidden_reason')) {
                    $table->string('admin_hidden_reason', 500)->nullable()->after('admin_hidden');
                }
                if (! Schema::hasColumn('nahau_chapter_translations', 'admin_hidden_at')) {
                    $table->timestamp('admin_hidden_at')->nullable()->after('admin_hidden_reason');
                }
                if (! Schema::hasColumn('nahau_chapter_translations', 'admin_hidden_by')) {
                    $table->unsignedBigInteger('admin_hidden_by')->nullable()->after('admin_hidden_at');
                }
            });
        }

        if (Schema::hasTable('nahau_chapter_audios')) {
            Schema::table('nahau_chapter_audios', function (Blueprint $table) {
                if (! Schema::hasColumn('nahau_chapter_audios', 'admin_hidden')) {
                    $table->boolean('admin_hidden')->default(false)->after('status');
                }
                if (! Schema::hasColumn('nahau_chapter_audios', 'admin_hidden_reason')) {
                    $table->string('admin_hidden_reason', 500)->nullable()->after('admin_hidden');
                }
                if (! Schema::hasColumn('nahau_chapter_audios', 'admin_hidden_at')) {
                    $table->timestamp('admin_hidden_at')->nullable()->after('admin_hidden_reason');
                }
                if (! Schema::hasColumn('nahau_chapter_audios', 'admin_hidden_by')) {
                    $table->unsignedBigInteger('admin_hidden_by')->nullable()->after('admin_hidden_at');
                }
            });
        }

        if (! Schema::hasTable('nahau_translator_alerts')) {
            Schema::create('nahau_translator_alerts', function (Blueprint $table) {
                $table->id();
                // Null = broadcast to all translators; non-null = targeted to specific translator
                $table->unsignedBigInteger('user_id')->nullable()->index();
                // 'translation_hidden' | 'audio_hidden'
                $table->string('kind', 40)->index();
                $table->unsignedBigInteger('news_id')->index();
                $table->unsignedBigInteger('target_id')->index();
                $table->string('language', 16)->default('en');
                $table->string('title', 255);
                $table->text('message');
                $table->string('reason', 500)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamp('read_at')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nahau_translator_alerts');

        if (Schema::hasTable('nahau_chapter_translations')) {
            Schema::table('nahau_chapter_translations', function (Blueprint $table) {
                foreach (['admin_hidden_by', 'admin_hidden_at', 'admin_hidden_reason', 'admin_hidden'] as $col) {
                    if (Schema::hasColumn('nahau_chapter_translations', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('nahau_chapter_audios')) {
            Schema::table('nahau_chapter_audios', function (Blueprint $table) {
                foreach (['admin_hidden_by', 'admin_hidden_at', 'admin_hidden_reason', 'admin_hidden'] as $col) {
                    if (Schema::hasColumn('nahau_chapter_audios', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
