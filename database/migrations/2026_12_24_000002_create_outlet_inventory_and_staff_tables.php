<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('outlet_inventories')) {
            Schema::create('outlet_inventories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('franchisee_id');
                $table->string('item_name');
                $table->string('sku', 100)->nullable();
                $table->string('category', 60)->default('chemicals');
                $table->decimal('quantity', 10, 2)->default(0);
                $table->string('unit', 30)->default('pcs');
                $table->decimal('min_stock_level', 10, 2)->default(5);
                $table->decimal('unit_cost', 10, 2)->default(0);
                $table->string('supplier_name')->nullable();
                $table->text('notes')->nullable();
                $table->date('last_restocked_at')->nullable();
                $table->timestamps();

                $table->foreign('franchisee_id')->references('id')->on('franchisees')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('outlet_staff')) {
            Schema::create('outlet_staff', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('franchisee_id');
                $table->unsignedBigInteger('washer_id')->nullable();
                $table->string('name');
                $table->string('phone', 20)->nullable();
                $table->string('email')->nullable();
                $table->string('role_title', 60)->default('washer');
                $table->decimal('salary', 10, 2)->default(0);
                $table->date('joining_date')->nullable();
                $table->string('status', 30)->default('active');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('franchisee_id')->references('id')->on('franchisees')->onDelete('cascade');
                $table->foreign('washer_id')->references('id')->on('washers')->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('outlet_staff');
        Schema::dropIfExists('outlet_inventories');
    }
};
