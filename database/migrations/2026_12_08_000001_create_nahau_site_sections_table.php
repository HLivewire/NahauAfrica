<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('nahau_site_sections')) {
            Schema::create('nahau_site_sections', function (Blueprint $table) {
                $table->id();
                $table->string('key', 80)->unique();
                $table->longText('data')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nahau_site_sections');
    }
};
