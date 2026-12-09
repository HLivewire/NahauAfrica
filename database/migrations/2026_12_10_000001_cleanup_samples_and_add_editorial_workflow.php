<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Editorial approval & Admin hide-reason columns on nahau_story_meta
        if (Schema::hasTable('nahau_story_meta')) {
            Schema::table('nahau_story_meta', function (Blueprint $table) {
                if (! Schema::hasColumn('nahau_story_meta', 'editorial_status')) {
                    $table->string('editorial_status', 32)->nullable()->after('visible')->index();
                }
                if (! Schema::hasColumn('nahau_story_meta', 'editorial_note')) {
                    $table->text('editorial_note')->nullable()->after('editorial_status');
                }
                if (! Schema::hasColumn('nahau_story_meta', 'admin_hidden_reason')) {
                    $table->text('admin_hidden_reason')->nullable()->after('editorial_note');
                }
                if (! Schema::hasColumn('nahau_story_meta', 'admin_hidden_at')) {
                    $table->timestamp('admin_hidden_at')->nullable()->after('admin_hidden_reason');
                }
                if (! Schema::hasColumn('nahau_story_meta', 'admin_hidden_by')) {
                    $table->unsignedBigInteger('admin_hidden_by')->nullable()->after('admin_hidden_at');
                }
            });

            // Backfill existing published stories as approved
            DB::table('nahau_story_meta as m')
                ->join('news as n', 'n.id', '=', 'm.news_id')
                ->whereNull('m.editorial_status')
                ->where('n.status', 1)
                ->update(['m.editorial_status' => 'approved']);
        }

        // 2. Mark contributors officially invited/added by Superadmin
        if (Schema::hasTable('nahau_authors')) {
            Schema::table('nahau_authors', function (Blueprint $table) {
                if (! Schema::hasColumn('nahau_authors', 'is_official_author')) {
                    $table->boolean('is_official_author')->default(false)->after('role');
                }
            });

            // Mark authors that were officially invited via admin or have contributor/author staff role
            if (Schema::hasColumn('nahau_authors', 'invitation_status')) {
                DB::table('nahau_authors')
                    ->whereNotNull('invitation_status')
                    ->update(['is_official_author' => true]);
            }
            if (Schema::hasTable('role_user') && Schema::hasTable('roles') && Schema::hasTable('users')) {
                $contribEmails = DB::table('users')
                    ->join('role_user', 'role_user.user_id', '=', 'users.id')
                    ->join('roles', 'roles.id', '=', 'role_user.role_id')
                    ->whereIn('roles.slug', ['contributor', 'author', 'writer'])
                    ->pluck('users.email')
                    ->filter()
                    ->all();
                if (! empty($contribEmails)) {
                    DB::table('nahau_authors')->whereIn('email', $contribEmails)->update(['is_official_author' => true]);
                }
            }
        }

        // 3. Editorial & Admin Hide-Reason Alerts (Admin -> EIC -> Author/Contributor/User)
        if (! Schema::hasTable('nahau_editorial_alerts')) {
            Schema::create('nahau_editorial_alerts', function (Blueprint $table) {
                $table->id();
                $table->string('audience', 20)->index(); // 'eic' | 'author'
                $table->string('recipient_email', 191)->nullable()->index();
                $table->unsignedBigInteger('news_id')->index();
                $table->unsignedBigInteger('series_id')->nullable()->index();
                $table->string('story_title', 255);
                $table->string('kind', 40)->index(); // 'admin_hidden' | 'eic_hidden_notice' | 'eic_rejected' | 'eic_approved'
                $table->text('reason')->nullable();
                $table->unsignedBigInteger('sent_by')->nullable();
                $table->timestamp('forwarded_to_author_at')->nullable();
                $table->timestamp('read_at')->nullable()->index();
                $table->timestamps();
            });
        }

        // 4. Per-item reader notification dismissals (disappear on view or Clear All)
        if (! Schema::hasTable('nahau_reader_notifications_dismissed')) {
            Schema::create('nahau_reader_notifications_dismissed', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('maanuser_id')->index();
                $table->string('notif_key', 120);
                $table->timestamp('dismissed_at')->nullable();
                $table->unique(['maanuser_id', 'notif_key'], 'nahau_rnd_user_key_uq');
            });
        }

        // 5. Idempotent cleanup of sample stories, sample heroes, sample carousel slides, and sample contributors
        $this->cleanupSampleData();
    }

    private function cleanupSampleData(): void
    {
        $sampleSeriesTitles = [
            'Test African Legends',
            'River of Tomorrow',
            'The Family Bridge',
            'Untitled Story',
        ];
        $sampleSeriesIds = Schema::hasTable('nahau_series')
            ? DB::table('nahau_series')->whereIn('title', $sampleSeriesTitles)->pluck('id')->all()
            : [];

        $sampleNewsTitles = [
            'Julius Nyerere',
            'Wangari Maathai',
            'Bibi Titi Mohammed',
            'Sunday Calls with Mama',
            'I Quit Banking to Farm Avocados',
            'Chapter Test',
            'Untitled Part 1',
            'Hey',
        ];

        $sampleNewsIds = DB::table('news')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where(function ($w) use ($sampleNewsTitles, $sampleSeriesIds) {
                $w->whereIn('news.title', $sampleNewsTitles)
                    ->orWhere(function ($w2) {
                        $w2->where('news.title', 'Chapter One')->whereNull('m.series_id');
                    });
                if (! empty($sampleSeriesIds)) {
                    $w->orWhereIn('m.series_id', $sampleSeriesIds);
                }
            })
            ->pluck('news.id')
            ->all();

        $sampleHeroIds = Schema::hasTable('nahau_heroes')
            ? DB::table('nahau_heroes')
                ->whereIn('name', ['Julius Nyerere', 'Wangari Maathai', 'Bibi Titi Mohammed'])
                ->orWhereIn('news_id', $sampleNewsIds ?: [-1])
                ->pluck('id')
                ->all()
            : [];

        if (Schema::hasTable('nahau_carousel')) {
            DB::table('nahau_carousel')
                ->where(function ($w) use ($sampleNewsIds, $sampleHeroIds) {
                    $w->whereIn('headline', ['Wangari Maathai', 'Bibi Titi Mohammed', 'Julius Nyerere', 'Test African Legends']);
                    if (! empty($sampleNewsIds)) {
                        $w->orWhereIn('news_id', $sampleNewsIds);
                    }
                    if (! empty($sampleHeroIds)) {
                        $w->orWhereIn('hero_id', $sampleHeroIds);
                    }
                })
                ->delete();
        }

        if (! empty($sampleHeroIds) && Schema::hasTable('nahau_heroes')) {
            DB::table('nahau_heroes')->whereIn('id', $sampleHeroIds)->delete();
        }

        if (! empty($sampleNewsIds)) {
            foreach (['nahau_story_meta', 'nahau_reads', 'nahau_reading', 'nahau_favorites', 'nahau_reading_list', 'nahau_chapter_translations', 'nahau_chapter_audios', 'nahau_translator_notifications_seen', 'newscomments'] as $tbl) {
                if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'news_id')) {
                    DB::table($tbl)->whereIn('news_id', $sampleNewsIds)->delete();
                }
            }
            DB::table('news')->whereIn('id', $sampleNewsIds)->delete();
        }

        if (! empty($sampleSeriesIds) && Schema::hasTable('nahau_series')) {
            DB::table('nahau_series')->whereIn('id', $sampleSeriesIds)->delete();
        }

        // Remove sample contributors (keep hamis/hamisi hussein, John Steven, Shamsi Hussein, Super Admin & any real users)
        if (Schema::hasTable('nahau_authors')) {
            $sampleAuthorIds = DB::table('nahau_authors')
                ->where(function ($w) {
                    $w->whereIn('name', ['Juma Mwakyusa', 'Baraka Ndege', 'Neema Kileo', 'Juma issa', 'wakili semkiwa', 'F P'])
                        ->orWhere('email', 'like', '%@example.com')
                        ->orWhere('email', 'like', '%@nahau.test');
                })
                ->pluck('id')
                ->all();
            if (! empty($sampleAuthorIds)) {
                if (Schema::hasTable('nahau_follows')) {
                    DB::table('nahau_follows')->whereIn('author_id', $sampleAuthorIds)->delete();
                }
                DB::table('nahau_authors')->whereIn('id', $sampleAuthorIds)->delete();
            }
        }

        // Remove sample/test reader accounts
        if (Schema::hasTable('maanusers')) {
            $sampleReaderIds = DB::table('maanusers')
                ->where(function ($w) {
                    $w->where('email', 'wakili@gmail.com')
                        ->orWhere('email', 'like', '%@example.com')
                        ->orWhere('email', 'like', '%@nahau.test');
                })
                ->pluck('id')
                ->all();
            if (! empty($sampleReaderIds)) {
                if (Schema::hasTable('nahau_follows')) {
                    DB::table('nahau_follows')->whereIn('maanuser_id', $sampleReaderIds)->delete();
                }
                DB::table('maanusers')->whereIn('id', $sampleReaderIds)->delete();
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nahau_reader_notifications_dismissed');
        Schema::dropIfExists('nahau_editorial_alerts');
    }
};
