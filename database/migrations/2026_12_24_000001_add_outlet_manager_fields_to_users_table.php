<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'outlet_owner_name')) {
                $table->string('outlet_owner_name')->nullable()->after('franchisee_id');
            }
            if (!Schema::hasColumn('users', 'outlet_location')) {
                $table->string('outlet_location')->nullable()->after('outlet_owner_name');
            }
            if (!Schema::hasColumn('users', 'outlet_address')) {
                $table->text('outlet_address')->nullable()->after('outlet_location');
            }
            if (!Schema::hasColumn('users', 'alternate_phone')) {
                $table->string('alternate_phone', 20)->nullable()->after('phone');
            }
            if (!Schema::hasColumn('users', 'outlet_manager_contact')) {
                $table->string('outlet_manager_contact', 20)->nullable()->after('outlet_address');
            }
            if (!Schema::hasColumn('users', 'agreement_date')) {
                $table->date('agreement_date')->nullable()->after('outlet_manager_contact');
            }
            if (!Schema::hasColumn('users', 'launch_date')) {
                $table->date('launch_date')->nullable()->after('agreement_date');
            }
            if (!Schema::hasColumn('users', 'outlet_status')) {
                $table->string('outlet_status', 50)->nullable()->after('launch_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [
                'outlet_owner_name',
                'outlet_location',
                'outlet_address',
                'alternate_phone',
                'outlet_manager_contact',
                'agreement_date',
                'launch_date',
                'outlet_status',
            ];

            foreach ($columns as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
