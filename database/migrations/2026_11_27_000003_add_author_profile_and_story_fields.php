<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add profile fields to maanusers
        Schema::table('maanusers', function (Blueprint $table) {
            if (!Schema::hasColumn('maanusers', 'photo')) {
                $table->string('photo')->nullable()->after('last_name');
            }
            if (!Schema::hasColumn('maanusers', 'cover')) {
                $table->string('cover')->nullable()->after('photo');
            }
            if (!Schema::hasColumn('maanusers', 'bio')) {
                $table->text('bio')->nullable()->after('cover');
            }
            if (!Schema::hasColumn('maanusers', 'country')) {
                $table->string('country')->nullable()->after('bio');
            }
            if (!Schema::hasColumn('maanusers', 'featured_stories')) {
                $table->text('featured_stories')->nullable()->after('country');
            }
        });

        // 2. Add extra profile fields to nahau_authors
        Schema::table('nahau_authors', function (Blueprint $table) {
            if (!Schema::hasColumn('nahau_authors', 'cover')) {
                $table->string('cover')->nullable()->after('photo');
            }
            if (!Schema::hasColumn('nahau_authors', 'country')) {
                $table->string('country')->nullable()->after('city');
            }
            if (!Schema::hasColumn('nahau_authors', 'featured_stories')) {
                $table->text('featured_stories')->nullable()->after('country');
            }
        });

        // 3. Add progression and published_at to nahau_submissions
        Schema::table('nahau_submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('nahau_submissions', 'progression')) {
                $table->string('progression', 30)->default('ongoing')->after('status'); // 'ongoing' or 'completed'
            }
            if (!Schema::hasColumn('nahau_submissions', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('progression');
            }
        });

        // 4. Add progress info to nahau_reading_list if missing
        Schema::table('nahau_reading_list', function (Blueprint $table) {
            if (!Schema::hasColumn('nahau_reading_list', 'last_news_id')) {
                $table->unsignedBigInteger('last_news_id')->nullable()->after('news_id');
            }
            if (!Schema::hasColumn('nahau_reading_list', 'progress_pct')) {
                $table->unsignedSmallInteger('progress_pct')->default(0)->after('last_news_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('maanusers', function (Blueprint $table) {
            $table->dropColumn(['photo', 'cover', 'bio', 'country', 'featured_stories']);
        });

        Schema::table('nahau_authors', function (Blueprint $table) {
            $table->dropColumn(['cover', 'country', 'featured_stories']);
        });

        Schema::table('nahau_submissions', function (Blueprint $table) {
            $table->dropColumn(['progression', 'published_at']);
        });

        Schema::table('nahau_reading_list', function (Blueprint $table) {
            $table->dropColumn(['last_news_id', 'progress_pct']);
        });
    }
};
