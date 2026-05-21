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
        Schema::create('ai_action_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->string('action_type');
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->json('details')->nullable();
            $table->json('result')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_learning_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->string('ai_role');
            $table->string('event_type');
            $table->json('context')->nullable();
            $table->json('result')->nullable();
            $table->boolean('approved')->nullable();
            $table->boolean('success')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_learning_logs');
        Schema::dropIfExists('ai_action_logs');
    }
};
