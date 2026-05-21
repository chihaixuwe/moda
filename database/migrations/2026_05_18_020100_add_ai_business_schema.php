<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku')->nullable()->after('id');
            $table->string('name')->nullable()->after('sku');
            $table->decimal('cost', 14, 2)->default(0)->after('name');
            $table->decimal('price', 14, 2)->default(0)->after('cost');
            $table->string('status')->default('active')->after('price');
        });

        Schema::table('stocks', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('id');
            $table->foreignId('warehouse_id')->nullable()->after('product_id');
            $table->integer('quantity')->default(0)->after('warehouse_id');
            $table->integer('safety_stock')->default(10)->after('quantity');
            $table->integer('reorder_point')->default(20)->after('safety_stock');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('id');
            $table->foreignId('user_id')->nullable()->after('customer_id');
            $table->decimal('total', 14, 2)->default(0)->after('user_id');
            $table->decimal('refund_amount', 14, 2)->default(0)->after('total');
            $table->string('status')->default('completed')->after('refund_amount');
            $table->date('order_date')->nullable()->after('status');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignId('sale_id')->nullable()->after('id');
            $table->foreignId('product_id')->nullable()->after('sale_id');
            $table->integer('quantity')->default(0)->after('product_id');
            $table->decimal('unit_price', 14, 2)->default(0)->after('quantity');
            $table->decimal('total_price', 14, 2)->default(0)->after('unit_price');
            $table->integer('returned')->default(0)->after('total_price');
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
            $table->string('location')->nullable()->after('name');
            $table->string('manager_name')->nullable()->after('location');
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->integer('lead_time_days')->default(7);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['sku', 'name', 'cost', 'price', 'status']);
        });

        Schema::table('stocks', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropForeign(['warehouse_id']);
            $table->dropColumn(['product_id', 'warehouse_id', 'quantity', 'safety_stock', 'reorder_point']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['user_id']);
            $table->dropColumn(['customer_id', 'user_id', 'total', 'refund_amount', 'status', 'order_date']);
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropForeign(['sale_id']);
            $table->dropForeign(['product_id']);
            $table->dropColumn(['sale_id', 'product_id', 'quantity', 'unit_price', 'total_price', 'returned']);
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropColumn(['name', 'location', 'manager_name']);
        });

        Schema::dropIfExists('customers');
        Schema::dropIfExists('suppliers');
    }
};