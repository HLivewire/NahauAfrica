<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'password_changed_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
            });
        }

        if (Schema::hasTable('nahau_reads')) {
            Schema::table('nahau_reads', function (Blueprint $table) {
                if (! Schema::hasColumn('nahau_reads', 'device_type')) {
                    $table->string('device_type', 16)->nullable()->index()->after('country');
                }
                if (! Schema::hasColumn('nahau_reads', 'traffic_source')) {
                    $table->string('traffic_source', 24)->nullable()->index()->after('device_type');
                }
            });
        }

        if (Schema::hasTable('nahau_story_meta')) {
            Schema::table('nahau_story_meta', function (Blueprint $table) {
                if (! Schema::hasColumn('nahau_story_meta', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable()->index()->after('published_at');
                }
                if (! Schema::hasColumn('nahau_story_meta', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable()->index()->after('approved_at');
                }
            });
        }

        if (! Schema::hasTable('nahau_search_logs')) {
            Schema::create('nahau_search_logs', function (Blueprint $table) {
                $table->id();
                $table->string('term', 160)->index();
                $table->unsignedInteger('results_count')->default(0);
                $table->unsignedBigInteger('matched_news_id')->nullable()->index();
                $table->string('visitor', 32)->nullable()->index();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (! Schema::hasTable('nahau_audio_events')) {
            Schema::create('nahau_audio_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('news_id')->index();
                $table->unsignedBigInteger('audio_id')->nullable()->index();
                $table->string('language', 12)->default('en')->index();
                $table->string('event_type', 16)->default('play')->index(); // play | complete
                $table->float('listened_seconds')->default(0);
                $table->float('duration_seconds')->default(0);
                $table->string('visitor', 32)->nullable()->index();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (! Schema::hasTable('nahau_request_metrics')) {
            Schema::create('nahau_request_metrics', function (Blueprint $table) {
                $table->id();
                $table->string('method', 8)->default('GET');
                $table->string('path', 191)->index();
                $table->unsignedSmallInteger('status_code')->default(200)->index();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->float('memory_mb')->default(0);
                $table->string('device_type', 16)->nullable()->index();
                $table->string('traffic_source', 24)->nullable()->index();
                $table->string('visitor', 32)->nullable()->index();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nahau_request_metrics');
        Schema::dropIfExists('nahau_audio_events');
        Schema::dropIfExists('nahau_search_logs');

        if (Schema::hasTable('nahau_story_meta')) {
            Schema::table('nahau_story_meta', function (Blueprint $table) {
                if (Schema::hasColumn('nahau_story_meta', 'approved_by')) {
                    $table->dropColumn('approved_by');
                }
                if (Schema::hasColumn('nahau_story_meta', 'approved_at')) {
                    $table->dropColumn('approved_at');
                }
            });
        }

        if (Schema::hasTable('nahau_reads')) {
            Schema::table('nahau_reads', function (Blueprint $table) {
                if (Schema::hasColumn('nahau_reads', 'traffic_source')) {
                    $table->dropColumn('traffic_source');
                }
                if (Schema::hasColumn('nahau_reads', 'device_type')) {
                    $table->dropColumn('device_type');
                }
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'password_changed_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('password_changed_at');
            });
        }
    }
};
