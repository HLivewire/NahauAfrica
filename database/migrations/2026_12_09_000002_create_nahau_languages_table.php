<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('nahau_languages')) {
            Schema::create('nahau_languages', function (Blueprint $table) {
                $table->id();
                $table->string('code', 12)->unique();
                $table->string('name', 80);
                $table->string('native_name', 80);
                $table->string('tts_code', 12)->nullable();
                $table->boolean('audio_supported')->default(true);
                $table->boolean('is_default')->default(false);
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamps();
            });

            $now = now();
            DB::table('nahau_languages')->insert([
                [
                    'code' => 'sw',
                    'name' => 'Kiswahili',
                    'native_name' => 'Kiswahili',
                    'tts_code' => 'sw',
                    'audio_supported' => true,
                    'is_default' => true,
                    'created_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'code' => 'en',
                    'name' => 'English',
                    'native_name' => 'English',
                    'tts_code' => 'en',
                    'audio_supported' => true,
                    'is_default' => true,
                    'created_by' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nahau_languages');
    }
};
