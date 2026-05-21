<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AIProvider;
use App\Models\AIHook;
use App\Models\AIAutomationJob;
use App\Models\AIDomainRegistry;

class AIInfrastructureSeeder extends Seeder
{
    public function run(): void
    {
        // Seed Providers
        $providers = [
            ['provider_type' => 'ollama', 'host' => env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'), 'model' => 'llama3', 'enabled' => true],
            ['provider_type' => 'openai', 'model' => 'gpt-4o', 'enabled' => true],
            ['provider_type' => 'claude', 'model' => 'claude-3-opus', 'enabled' => false],
            ['provider_type' => 'deepseek', 'model' => 'deepseek-chat', 'enabled' => true],
        ];

        foreach ($providers as $provider) {
            AIProvider::create($provider);
        }

        // Seed some Hooks
        $hooks = [
            ['page' => 'Products', 'action' => 'Create', 'runtime_action_id' => 'generate_description'],
            ['page' => 'Sales', 'action' => 'Complete', 'runtime_action_id' => 'analyze_customer_value'],
            ['page' => 'Purchases', 'action' => 'LowStock', 'runtime_action_id' => 'auto_restock_plan'],
        ];

        foreach ($hooks as $hook) {
            AIHook::create($hook);
        }

        // Seed Automation Jobs
        $jobs = [
            ['type' => 'automation', 'name' => 'TikTok Trend Sync', 'status' => 'active'],
            ['type' => 'automation', 'name' => 'WhatsApp CRM Auto-Reply', 'status' => 'active'],
            ['type' => 'commerce', 'name' => 'AI Product Image Generator', 'status' => 'active'],
            ['type' => 'commerce', 'name' => 'Dynamic Price Optimizer', 'status' => 'inactive'],
        ];

        foreach ($jobs as $job) {
            AIAutomationJob::create($job);
        }

        // Seed Domain Registry
        $domains = [
            ['name' => 'frontend', 'domain' => 'admin.deepay.erp'],
            ['name' => 'store', 'domain' => 'shop.deepay.erp'],
        ];

        foreach ($domains as $domain) {
            AIDomainRegistry::create($domain);
        }
    }
}
