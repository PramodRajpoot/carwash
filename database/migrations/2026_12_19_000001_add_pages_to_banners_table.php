<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            if (!Schema::hasColumn('banners', 'pages')) {
                $table->json('pages')->nullable()->after('is_active');
            }
        });

        // Default existing banners to show on all three pages so nothing disappears unexpectedly
        DB::table('banners')
            ->whereNull('pages')
            ->update(['pages' => json_encode(['home', 'outlet', 'become_partner'])]);
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            if (Schema::hasColumn('banners', 'pages')) {
                $table->dropColumn('pages');
            }
        });
    }
};

