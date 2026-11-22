<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The carousel table may now hold any number of slides; only 4 can be active (shown on Home) at once.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nahau_carousel', function (Blueprint $t) {
            $t->dropUnique(['slot']);
        });
        Schema::table('nahau_carousel', function (Blueprint $t) {
            $t->unsignedSmallInteger('slot')->default(0)->change();   // now only the display order
        });
    }

    public function down(): void
    {
    }
};
