<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'franchisee_id')) {
                $table->unsignedBigInteger('franchisee_id')->nullable()->after('role');
                $table->foreign('franchisee_id')
                    ->references('id')
                    ->on('franchisees')
                    ->onDelete('set null');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'franchisee_id')) {
                $table->dropForeign(['franchisee_id']);
                $table->dropColumn('franchisee_id');
            }
        });
    }
};

