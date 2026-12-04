<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('nahau_story_meta') && ! Schema::hasColumn('nahau_story_meta', 'visible')) {
            Schema::table('nahau_story_meta', function (Blueprint $table) {
                $table->boolean('visible')->default(true)->index();
            });
        }

        if (Schema::hasTable('nahau_opportunities')) {
            Schema::table('nahau_opportunities', function (Blueprint $table) {
                if (! Schema::hasColumn('nahau_opportunities', 'opening_date')) {
                    $table->date('opening_date')->nullable()->after('description');
                }
                if (! Schema::hasColumn('nahau_opportunities', 'visible')) {
                    $table->boolean('visible')->default(true)->index()->after('status');
                }
            });
        }

        if (Schema::hasTable('nahau_authors')) {
            Schema::table('nahau_authors', function (Blueprint $table) {
                if (! Schema::hasColumn('nahau_authors', 'invitation_status')) {
                    $table->string('invitation_status', 32)->nullable()->after('show_on_home');
                }
                if (! Schema::hasColumn('nahau_authors', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable()->index()->after('invitation_status');
                }
            });
        }

        if (Schema::hasTable('nahau_pages') && ! Schema::hasColumn('nahau_pages', 'visible')) {
            Schema::table('nahau_pages', function (Blueprint $table) {
                $table->boolean('visible')->default(true)->index();
            });
        }

        if (Schema::hasTable('nahau_team') && ! Schema::hasColumn('nahau_team', 'visible')) {
            Schema::table('nahau_team', function (Blueprint $table) {
                $table->boolean('visible')->default(true)->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('nahau_story_meta') && Schema::hasColumn('nahau_story_meta', 'visible')) {
            Schema::table('nahau_story_meta', fn (Blueprint $table) => $table->dropColumn('visible'));
        }
        if (Schema::hasTable('nahau_opportunities')) {
            Schema::table('nahau_opportunities', function (Blueprint $table) {
                if (Schema::hasColumn('nahau_opportunities', 'opening_date')) {
                    $table->dropColumn('opening_date');
                }
                if (Schema::hasColumn('nahau_opportunities', 'visible')) {
                    $table->dropColumn('visible');
                }
            });
        }
        if (Schema::hasTable('nahau_authors')) {
            Schema::table('nahau_authors', function (Blueprint $table) {
                if (Schema::hasColumn('nahau_authors', 'invitation_status')) {
                    $table->dropColumn('invitation_status');
                }
                if (Schema::hasColumn('nahau_authors', 'user_id')) {
                    $table->dropColumn('user_id');
                }
            });
        }
        if (Schema::hasTable('nahau_pages') && Schema::hasColumn('nahau_pages', 'visible')) {
            Schema::table('nahau_pages', fn (Blueprint $table) => $table->dropColumn('visible'));
        }
        if (Schema::hasTable('nahau_team') && Schema::hasColumn('nahau_team', 'visible')) {
            Schema::table('nahau_team', fn (Blueprint $table) => $table->dropColumn('visible'));
        }
    }
};
