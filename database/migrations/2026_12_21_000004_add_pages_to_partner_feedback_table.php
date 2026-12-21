<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_feedback', function (Blueprint $table) {
            if (!Schema::hasColumn('partner_feedback', 'pages')) {
                $table->json('pages')->nullable()->after('is_active');
            }
        });

        DB::table('partner_feedback')
            ->whereNull('pages')
            ->update(['pages' => json_encode(['home', 'outlet'])]);
    }

    public function down(): void
    {
        Schema::table('partner_feedback', function (Blueprint $table) {
            if (Schema::hasColumn('partner_feedback', 'pages')) {
                $table->dropColumn('pages');
            }
        });
    }
};
