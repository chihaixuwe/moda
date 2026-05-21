<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. AI Providers
        if (!Schema::hasTable('ai_providers')) {
            Schema::create('ai_providers', function (Blueprint $table) {
                $table->id();
                $table->string('provider_type'); // ollama, openai, claude, deepseek, etc.
                $table->string('host')->nullable();
                $table->text('api_key')->nullable();
                $table->string('model')->nullable();
                $table->boolean('enabled')->default(true);
                $table->boolean('paused')->default(false);
                $table->string('status')->default('online');
                $table->timestamps();
            });
        }

        // 2. AI Runtime Tasks (Unifying existing ai_tasks)
        if (!Schema::hasTable('ai_runtime_tasks')) {
            Schema::create('ai_runtime_tasks', function (Blueprint $table) {
                $table->id();
                $table->string('action');
                $table->string('module');
                $table->string('provider_id')->nullable();
                $table->json('payload')->nullable();
                $table->json('result')->nullable();
                $table->string('status')->default('pending');
                $table->integer('duration')->nullable(); // in ms
                $table->timestamps();
            });
        }

        // 3. AI Runtime Logs
        if (!Schema::hasTable('ai_runtime_logs')) {
            Schema::create('ai_runtime_logs', function (Blueprint $table) {
                $table->id();
                $table->text('prompt')->nullable();
                $table->text('execution_detail')->nullable();
                $table->string('hook_id')->nullable();
                $table->text('error')->nullable();
                $table->string('automation_id')->nullable();
                $table->timestamps();
            });
        }

        // 4. AI Context Sessions
        if (!Schema::hasTable('ai_context_sessions')) {
            Schema::create('ai_context_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('current_page')->nullable();
                $table->string('current_module')->nullable();
                $table->json('selected_rows')->nullable();
                $table->json('filters')->nullable();
                $table->json('current_entity')->nullable();
                $table->timestamps();
            });
        }

        // 5. AI Hooks
        if (!Schema::hasTable('ai_hooks')) {
            Schema::create('ai_hooks', function (Blueprint $table) {
                $table->id();
                $table->string('page');
                $table->string('button_id')->nullable();
                $table->string('action');
                $table->string('runtime_action_id')->nullable();
                $table->boolean('enabled')->default(true);
                $table->timestamps();
            });
        }

        // 6. AI Permissions
        if (!Schema::hasTable('ai_permissions')) {
            Schema::create('ai_permissions', function (Blueprint $table) {
                $table->id();
                $table->string('role_id');
                $table->string('action');
                $table->boolean('allowed')->default(true);
                $table->timestamps();
            });
        }

        // 7. AI Memory (Enhancing existing ai_memories)
        if (!Schema::hasTable('ai_unified_memory')) {
            Schema::create('ai_unified_memory', function (Blueprint $table) {
                $table->id();
                $table->string('category'); // customer, campaign, product, etc.
                $table->string('memory_key');
                $table->json('value')->nullable();
                $table->text('summary')->nullable();
                $table->timestamps();
            });
        }

        // 8. AI Automation Jobs
        if (!Schema::hasTable('ai_automation_jobs')) {
            Schema::create('ai_automation_jobs', function (Blueprint $table) {
                $table->id();
                $table->string('type'); // tiktok, whatsapp, seo, autopublish
                $table->string('name');
                $table->json('config')->nullable();
                $table->string('status')->default('active');
                $table->timestamp('last_run_at')->nullable();
                $table->timestamps();
            });
        }

        // 9. Domain Registry (Unified)
        if (!Schema::hasTable('ai_domain_registry')) {
            Schema::create('ai_domain_registry', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // backend, frontend, store, api, etc.
                $table->string('domain');
                $table->string('base_url')->nullable();
                $table->timestamps();
            });
        }

        // 10. AI Provider Health
        if (!Schema::hasTable('ai_provider_health')) {
            Schema::create('ai_provider_health', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('provider_id');
                $table->integer('response_time')->nullable(); // in ms
                $table->integer('tokens_used')->default(0);
                $table->boolean('is_online')->default(true);
                $table->integer('failure_count')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_provider_health');
        Schema::dropIfExists('ai_domain_registry');
        Schema::dropIfExists('ai_automation_jobs');
        Schema::dropIfExists('ai_unified_memory');
        Schema::dropIfExists('ai_permissions');
        Schema::dropIfExists('ai_hooks');
        Schema::dropIfExists('ai_context_sessions');
        Schema::dropIfExists('ai_runtime_logs');
        Schema::dropIfExists('ai_runtime_tasks');
        Schema::dropIfExists('ai_providers');
    }
};
