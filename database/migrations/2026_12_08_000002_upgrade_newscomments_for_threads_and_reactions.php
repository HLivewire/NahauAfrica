<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('newscomments')) {
            Schema::table('newscomments', function (Blueprint $table) {
                if (! Schema::hasColumn('newscomments', 'parent_id')) {
                    $table->unsignedBigInteger('parent_id')->nullable()->after('news_id')->index();
                }
                if (! Schema::hasColumn('newscomments', 'maanuser_id')) {
                    $table->unsignedBigInteger('maanuser_id')->nullable()->after('parent_id')->index();
                }
                if (! Schema::hasColumn('newscomments', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable()->after('maanuser_id')->index();
                }
                if (! Schema::hasColumn('newscomments', 'likes_count')) {
                    $table->unsignedInteger('likes_count')->default(0)->after('comment');
                }
                if (! Schema::hasColumn('newscomments', 'dislikes_count')) {
                    $table->unsignedInteger('dislikes_count')->default(0)->after('likes_count');
                }
            });
        }

        if (! Schema::hasTable('newscomment_reactions')) {
            Schema::create('newscomment_reactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('comment_id')->index();
                $table->string('actor_key', 80)->index();
                $table->string('reaction', 12);
                $table->timestamps();
                $table->unique(['comment_id', 'actor_key']);
            });
        }

        if (Schema::hasTable('nahau_reads') && ! Schema::hasColumn('nahau_reads', 'viewer_user_id')) {
            Schema::table('nahau_reads', function (Blueprint $table) {
                $table->unsignedBigInteger('viewer_user_id')->nullable()->after('maanuser_id')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('newscomment_reactions');
        if (Schema::hasTable('newscomments')) {
            Schema::table('newscomments', function (Blueprint $table) {
                foreach (['parent_id', 'maanuser_id', 'user_id', 'likes_count', 'dislikes_count'] as $col) {
                    if (Schema::hasColumn('newscomments', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
        if (Schema::hasTable('nahau_reads') && Schema::hasColumn('nahau_reads', 'viewer_user_id')) {
            Schema::table('nahau_reads', function (Blueprint $table) {
                $table->dropColumn('viewer_user_id');
            });
        }
    }
};
