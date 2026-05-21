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
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->foreignId('supplier_id')->nullable();
            $table->string('status')->default('draft');
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->json('details')->nullable();
            $table->boolean('ai_generated')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->string('task_name');
            $table->string('status')->default('pending');
            $table->json('payload')->nullable();
            $table->timestamp('performed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->string('action_type');
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->json('details')->nullable();
            $table->string('status')->default('completed');
            $table->timestamps();
        });

        Schema::create('ai_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->string('category');
            $table->string('title');
            $table->json('data')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->string('title');
            $table->text('message');
            $table->string('severity')->default('warning');
            $table->json('meta')->nullable();
            $table->boolean('read')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_alerts');
        Schema::dropIfExists('ai_predictions');
        Schema::dropIfExists('ai_actions');
        Schema::dropIfExists('ai_tasks');
        Schema::dropIfExists('purchase_orders');
    }
};