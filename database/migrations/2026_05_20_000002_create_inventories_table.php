<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventories')) {
            Schema::create('inventories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id')->nullable();
                $table->string('sku')->nullable();
                $table->string('warehouse')->nullable();
                $table->integer('quantity')->default(0);
                $table->integer('forecast_demand')->default(0);
                $table->integer('minimum_stock')->default(0);
                $table->string('status')->default('active');
                $table->json('meta')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};
