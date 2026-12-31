<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('nahau_newsletter_events')) {
            Schema::create('nahau_newsletter_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('campaign_id')->nullable()->index();
                $table->unsignedBigInteger('subscriber_id')->nullable()->index();
                $table->unsignedBigInteger('story_id')->nullable()->index();
                $table->string('event_type', 24)->index(); // open | click | story_view
                $table->string('ip_hash', 64)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (Schema::hasTable('nahau_messages')) {
            Schema::table('nahau_messages', function (Blueprint $table) {
                if (! Schema::hasColumn('nahau_messages', 'viewed_at')) {
                    $table->timestamp('viewed_at')->nullable()->after('status');
                }
                if (! Schema::hasColumn('nahau_messages', 'replied_at')) {
                    $table->timestamp('replied_at')->nullable()->after('viewed_at');
                }
                if (! Schema::hasColumn('nahau_messages', 'replied_by')) {
                    $table->unsignedBigInteger('replied_by')->nullable()->after('replied_at');
                }
                if (! Schema::hasColumn('nahau_messages', 'reply_body')) {
                    $table->text('reply_body')->nullable()->after('replied_by');
                }
                if (! Schema::hasColumn('nahau_messages', 'resolved_at')) {
                    $table->timestamp('resolved_at')->nullable()->after('reply_body');
                }
                if (! Schema::hasColumn('nahau_messages', 'reopened_count')) {
                    $table->unsignedInteger('reopened_count')->default(0)->after('resolved_at');
                }
                if (! Schema::hasColumn('nahau_messages', 'satisfaction_rating')) {
                    $table->unsignedTinyInteger('satisfaction_rating')->nullable()->after('reopened_count');
                }
                if (! Schema::hasColumn('nahau_messages', 'source')) {
                    $table->string('source', 32)->default('contact_form')->after('satisfaction_rating');
                }
                if (! Schema::hasColumn('nahau_messages', 'is_spam')) {
                    $table->boolean('is_spam')->default(false)->after('source');
                }
                if (! Schema::hasColumn('nahau_messages', 'feedback_token')) {
                    $table->string('feedback_token', 64)->nullable()->index()->after('is_spam');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nahau_newsletter_events');

        if (Schema::hasTable('nahau_messages')) {
            Schema::table('nahau_messages', function (Blueprint $table) {
                $cols = [
                    'viewed_at', 'replied_at', 'replied_by', 'reply_body',
                    'resolved_at', 'reopened_count', 'satisfaction_rating',
                    'source', 'is_spam', 'feedback_token',
                ];
                foreach ($cols as $c) {
                    if (Schema::hasColumn('nahau_messages', $c)) {
                        $table->dropColumn($c);
                    }
                }
            });
        }
    }
};
