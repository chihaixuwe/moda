<?php

namespace App\AI\Browser;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class PageStrategyEngine
{
    protected array $strategies;

    public function __construct()
    {
        $this->strategies = $this->loadDefaultStrategies();
    }

    public static function make(): self
    {
        return new self();
    }

    public function getStrategies(): array
    {
        return $this->strategies;
    }

    public function determineStrategy(string $intentType, array $payload): array
    {
        Log::info("[PageStrategyEngine] Determining strategy", [
            'intent_type' => $intentType,
        ]);

        $strategy = $this->strategies[$intentType] ?? $this->strategies['default'];

        $strategy = array_merge($strategy, [
            'intent_type' => $intentType,
            'payload' => $payload,
            'determined_at' => Carbon::now()->toDateTimeString(),
        ]);

        Log::info("[PageStrategyEngine] Strategy determined", [
            'strategy_type' => $strategy['type'] ?? 'unknown',
        ]);

        return $strategy;
    }

    protected function loadDefaultStrategies(): array
    {
        return [
            'purchase.create_order' => [
                'type' => 'purchase.create_order',
                'name' => '采购订单策略',
                'description' => '创建采购订单的完整流程',
                'page_types' => ['login', 'search', 'product', 'checkout'],
                'requires_login' => true,
                'requires_search' => true,
                'requires_confirmation' => true,
                'risk_level' => 'medium',
            ],
            'inventory.check_stock' => [
                'type' => 'inventory.check_stock',
                'name' => '库存查询策略',
                'description' => '查询库存的流程',
                'page_types' => ['inventory', 'search'],
                'requires_login' => true,
                'requires_search' => true,
                'requires_confirmation' => false,
                'risk_level' => 'low',
            ],
            'supplier.login' => [
                'type' => 'supplier.login',
                'name' => '登录策略',
                'description' => '登录供应商后台的流程',
                'page_types' => ['login'],
                'requires_login' => false,
                'requires_search' => false,
                'requires_confirmation' => false,
                'risk_level' => 'low',
            ],
            'product.search' => [
                'type' => 'product.search',
                'name' => '商品搜索策略',
                'description' => '搜索商品的流程',
                'page_types' => ['search', 'product_list'],
                'requires_login' => true,
                'requires_search' => true,
                'requires_confirmation' => false,
                'risk_level' => 'low',
            ],
            'default' => [
                'type' => 'default',
                'name' => '默认策略',
                'description' => '默认的浏览器操作策略',
                'page_types' => ['default'],
                'requires_login' => false,
                'requires_search' => false,
                'requires_confirmation' => false,
                'risk_level' => 'low',
            ],
        ];
    }

    public function getStrategy(string $strategyType): ?array
    {
        return $this->strategies[$strategyType] ?? null;
    }

    public function registerStrategy(string $strategyType, array $strategy): self
    {
        $this->strategies[$strategyType] = $strategy;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'strategies_count' => count($this->strategies),
            'strategies' => $this->strategies,
        ];
    }

    public function toText(): string
    {
        $text = "【Page Strategy Engine】\n";
        $text .= "策略数量: " . count($this->strategies) . "\n";

        if (count($this->strategies) > 0) {
            $text .= "\n策略列表:\n";
            foreach ($this->strategies as $type => $strategy) {
                $name = $strategy['name'] ?? 'Unknown';
                $riskLevel = $strategy['risk_level'] ?? 'low';
                $text .= "\n  {$type}: {$name}\n";
                $text .= "      风险等级: {$riskLevel}\n";
            }
        }

        return $text;
    }
}
