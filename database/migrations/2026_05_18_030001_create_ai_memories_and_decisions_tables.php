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
        Schema::create('ai_memories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->string('department');
            $table->string('category')->nullable();
            $table->string('memory_key')->nullable();
            $table->json('value')->nullable();
            $table->text('summary')->nullable();
            $table->string('source')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->string('ai_role');
            $table->string('decision_type');
            $table->json('payload')->nullable();
            $table->string('status')->default('pending');
            $table->boolean('approved')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_decisions');
        Schema::dropIfExists('ai_memories');
    }
};
