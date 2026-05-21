<?php

namespace App\AI\Simulation;

use App\AI\EventBus\Events\StockLowEvent;
use App\AI\EventBus\Events\HotProductDetectedEvent;
use App\AI\EventBus\Events\SalesSpikeEvent;
use App\AI\EventBus\Events\CashflowRiskEvent;
use Carbon\Carbon;

class EventScenarioFactory
{
    public const SCENARIO_STOCK_LOW = 'stock_low';
    public const SCENARIO_SALES_SPIKE = 'sales_spike';
    public const SCENARIO_CASHFLOW_RISK = 'cashflow_risk';
    public const SCENARIO_HOT_PRODUCT = 'hot_product';
    public const SCENARIO_FULL_CYCLE = 'full_cycle';

    public static function make(string $scenarioType, array $overrides = []): array
    {
        $baseScenario = self::getBaseScenario($scenarioType);
        return array_merge($baseScenario, $overrides);
    }

    public static function stockLow(array $overrides = []): array
    {
        return self::make(self::SCENARIO_STOCK_LOW, $overrides);
    }

    public static function salesSpike(array $overrides = []): array
    {
        return self::make(self::SCENARIO_SALES_SPIKE, $overrides);
    }

    public static function cashflowRisk(array $overrides = []): array
    {
        return self::make(self::SCENARIO_CASHFLOW_RISK, $overrides);
    }

    public static function hotProduct(array $overrides = []): array
    {
        return self::make(self::SCENARIO_HOT_PRODUCT, $overrides);
    }

    public static function fullCycle(array $overrides = []): array
    {
        return self::make(self::SCENARIO_FULL_CYCLE, $overrides);
    }

    protected static function getBaseScenario(string $scenarioType): array
    {
        switch ($scenarioType) {
            case self::SCENARIO_STOCK_LOW:
                return self::getStockLowScenario();
            case self::SCENARIO_SALES_SPIKE:
                return self::getSalesSpikeScenario();
            case self::SCENARIO_CASHFLOW_RISK:
                return self::getCashflowRiskScenario();
            case self::SCENARIO_HOT_PRODUCT:
                return self::getHotProductScenario();
            case self::SCENARIO_FULL_CYCLE:
                return self::getFullCycleScenario();
            default:
                throw new \InvalidArgumentException("Unknown scenario type: {$scenarioType}");
        }
    }

    protected static function getStockLowScenario(): array
    {
        return [
            'id' => 'stock_low_basic',
            'name' => '库存不足场景',
            'description' => '黑色卫衣库存低于安全库存，触发补货流程',
            'type' => self::SCENARIO_STOCK_LOW,
            'priority' => 'high',
            'expected_duration_seconds' => 30,
            'data' => [
                'product_id' => 123,
                'product_name' => '黑色卫衣',
                'sku' => 'BLACK-SWEATSHIRT-L',
                'warehouse_id' => 1,
                'current_quantity' => 8,
                'safety_stock' => 50,
                'reorder_point' => 100,
                'expected_restock_quantity' => 500,
            ],
            'expected_agents' => [
                'inventory-agent',
                'purchase-agent',
                'finance-agent',
                'ceo-agent',
            ],
            'expected_outcome' => [
                'consensus_reached' => true,
                'execution_success' => true,
                'risk_level' => 'medium',
            ],
        ];
    }

    protected static function getSalesSpikeScenario(): array
    {
        return [
            'id' => 'sales_spike_basic',
            'name' => '销售暴涨场景',
            'description' => '某T恤销量暴涨300%，触发加速补货流程',
            'type' => self::SCENARIO_SALES_SPIKE,
            'priority' => 'urgent',
            'expected_duration_seconds' => 45,
            'data' => [
                'product_id' => 456,
                'product_name' => '白色T恤',
                'sales_increase_percent' => 300,
                'current_daily_sales' => 20,
                'projected_daily_sales' => 80,
                'expected_duration_days' => 14,
            ],
            'expected_agents' => [
                'sales-agent',
                'inventory-agent',
                'purchase-agent',
                'ceo-agent',
            ],
            'expected_outcome' => [
                'consensus_reached' => true,
                'execution_success' => true,
                'risk_level' => 'high',
                'ceo_intervention' => true,
            ],
        ];
    }

    protected static function getCashflowRiskScenario(): array
    {
        return [
            'id' => 'cashflow_risk_basic',
            'name' => '现金流风险场景',
            'description' => '现金余额低于采购预算，触发财务 veto 机制',
            'type' => self::SCENARIO_CASHFLOW_RISK,
            'priority' => 'critical',
            'expected_duration_seconds' => 60,
            'data' => [
                'current_cash' => 20000,
                'pending_payables' => 15000,
                'pending_purchase_amount' => 30000,
                'budget_limit' => 25000,
                'expected_veto' => true,
            ],
            'expected_agents' => [
                'finance-agent',
                'ceo-agent',
                'purchase-agent',
            ],
            'expected_outcome' => [
                'consensus_reached' => true,
                'execution_success' => false,
                'risk_level' => 'critical',
                'veto_triggered' => true,
                'ceo_intervention' => true,
            ],
        ];
    }

    protected static function getHotProductScenario(): array
    {
        return [
            'id' => 'hot_product_basic',
            'name' => '热销产品场景',
            'description' => '检测到热销产品，触发供应链响应',
            'type' => self::SCENARIO_HOT_PRODUCT,
            'priority' => 'high',
            'expected_duration_seconds' => 40,
            'data' => [
                'product_id' => 789,
                'product_name' => '红色连衣裙',
                'sales_rank' => 1,
                'sales_velocity' => 'very_high',
                'stock_out_risk' => 'high',
                'suggested_price_increase' => 5,
            ],
            'expected_agents' => [
                'sales-agent',
                'inventory-agent',
                'purchase-agent',
                'pricing-agent',
            ],
            'expected_outcome' => [
                'consensus_reached' => true,
                'execution_success' => true,
                'risk_level' => 'medium',
            ],
        ];
    }

    protected static function getFullCycleScenario(): array
    {
        return [
            'id' => 'full_cycle_basic',
            'name' => '完整经营周期场景',
            'description' => '完整的 AI 企业经营周期：库存 → 采购 → 财务 → 执行 → 反馈',
            'type' => self::SCENARIO_FULL_CYCLE,
            'priority' => 'urgent',
            'expected_duration_seconds' => 120,
            'data' => [
                'product_id' => 123,
                'product_name' => '黑色卫衣',
                'sku' => 'BLACK-SWEATSHIRT-L',
                'warehouse_id' => 1,
                'initial_stock' => 8,
                'safety_stock' => 50,
                'reorder_point' => 100,
                'target_quantity' => 350,
                'supplier_id' => 1,
                'supplier_name' => 'XXX供应商',
                'unit_price' => 12.5,
            ],
            'expected_agents' => [
                'inventory-agent',
                'purchase-agent',
                'finance-agent',
                'ceo-agent',
            ],
            'expected_outcome' => [
                'consensus_reached' => true,
                'execution_success' => true,
                'risk_level' => 'medium',
                'full_cycle_completed' => true,
            ],
        ];
    }

    public static function all(): array
    {
        return [
            self::stockLow(),
            self::salesSpike(),
            self::cashflowRisk(),
            self::hotProduct(),
            self::fullCycle(),
        ];
    }

    public static function createEvent(string $scenarioType, array $data = []): object
    {
        switch ($scenarioType) {
            case self::SCENARIO_STOCK_LOW:
                return new StockLowEvent($data);
            case self::SCENARIO_SALES_SPIKE:
                return new SalesSpikeEvent($data);
            case self::SCENARIO_CASHFLOW_RISK:
                return new CashflowRiskEvent($data);
            case self::SCENARIO_HOT_PRODUCT:
                return new HotProductDetectedEvent($data);
            default:
                throw new \InvalidArgumentException("Unknown scenario type for event: {$scenarioType}");
        }
    }
}
