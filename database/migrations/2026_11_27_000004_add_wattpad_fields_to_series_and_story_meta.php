<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nahau_series', function (Blueprint $table) {
            if (!Schema::hasColumn('nahau_series', 'language')) {
                $table->string('language', 10)->default('en')->after('slug');
            }
            if (!Schema::hasColumn('nahau_series', 'story_type')) {
                $table->string('story_type', 50)->default('fiction')->after('language');
            }
            if (!Schema::hasColumn('nahau_series', 'genre')) {
                $table->string('genre', 80)->nullable()->after('story_type');
            }
            if (!Schema::hasColumn('nahau_series', 'genre_2')) {
                $table->string('genre_2', 80)->nullable()->after('genre');
            }
            if (!Schema::hasColumn('nahau_series', 'genre_3')) {
                $table->string('genre_3', 80)->nullable()->after('genre_2');
            }
            if (!Schema::hasColumn('nahau_series', 'copyright')) {
                $table->string('copyright', 100)->default('All Rights Reserved')->after('genre_3');
            }
            if (!Schema::hasColumn('nahau_series', 'rating')) {
                $table->string('rating', 20)->default('general')->after('copyright');
            }
            if (!Schema::hasColumn('nahau_series', 'progression')) {
                $table->string('progression', 30)->default('ongoing')->after('rating'); // 'ongoing' or 'completed'
            }
            if (!Schema::hasColumn('nahau_series', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('progression');
            }
        });

        Schema::table('nahau_story_meta', function (Blueprint $table) {
            if (!Schema::hasColumn('nahau_story_meta', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('updated_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('nahau_series', function (Blueprint $table) {
            $table->dropColumn([
                'language', 'story_type', 'genre', 'genre_2', 'genre_3',
                'copyright', 'rating', 'progression', 'published_at'
            ]);
        });

        Schema::table('nahau_story_meta', function (Blueprint $table) {
            $table->dropColumn(['published_at']);
        });
    }
};
