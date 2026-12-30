<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('nahau_authors')) {
            Schema::table('nahau_authors', function (Blueprint $table) {
                if (! Schema::hasColumn('nahau_authors', 'is_blocked')) {
                    $table->boolean('is_blocked')->default(false)->index();
                }
                if (! Schema::hasColumn('nahau_authors', 'blocked_at')) {
                    $table->timestamp('blocked_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('maanusers') && ! Schema::hasColumn('maanusers', 'is_blocked')) {
            Schema::table('maanusers', function (Blueprint $table) {
                $table->boolean('is_blocked')->default(false)->index();
            });
        }

        if (! Schema::hasTable('nahau_active_presence')) {
            Schema::create('nahau_active_presence', function (Blueprint $table) {
                $table->id();
                $table->string('presence_key', 80)->unique();
                $table->string('user_type', 16)->default('guest')->index(); // reader | staff | guest
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('path', 191)->nullable();
                $table->timestamp('last_seen_at')->useCurrent()->index();
            });
        }

        if (Schema::hasTable('nahau_subscribers')) {
            Schema::table('nahau_subscribers', function (Blueprint $table) {
                if (! Schema::hasColumn('nahau_subscribers', 'interests')) {
                    $table->json('interests')->nullable();
                }
                if (! Schema::hasColumn('nahau_subscribers', 'language')) {
                    $table->string('language', 12)->default('both');
                }
                if (! Schema::hasColumn('nahau_subscribers', 'manage_token')) {
                    $table->string('manage_token', 80)->nullable()->index();
                }
            });
        }

        if (! Schema::hasTable('nahau_newsletter_campaigns')) {
            Schema::create('nahau_newsletter_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('subject', 200);
                $table->string('section', 40)->nullable()->index();
                $table->unsignedBigInteger('story_id')->nullable()->index();
                $table->text('body');
                $table->unsignedInteger('recipients_count')->default(0);
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->unsignedBigInteger('sent_by')->nullable();
                $table->timestamp('sent_at')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nahau_newsletter_campaigns');
        Schema::dropIfExists('nahau_active_presence');

        if (Schema::hasTable('nahau_subscribers')) {
            Schema::table('nahau_subscribers', function (Blueprint $table) {
                foreach (['manage_token', 'language', 'interests'] as $col) {
                    if (Schema::hasColumn('nahau_subscribers', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('maanusers') && Schema::hasColumn('maanusers', 'is_blocked')) {
            Schema::table('maanusers', function (Blueprint $table) {
                $table->dropColumn('is_blocked');
            });
        }

        if (Schema::hasTable('nahau_authors')) {
            Schema::table('nahau_authors', function (Blueprint $table) {
                foreach (['blocked_at', 'is_blocked'] as $col) {
                    if (Schema::hasColumn('nahau_authors', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
