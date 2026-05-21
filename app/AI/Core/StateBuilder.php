<?php

namespace App\AI\Core;

use App\AI\Procurement\ProcurementContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class StateBuilder
{
    protected string $builderId;
    protected array $config;
    protected array $metadata;

    public function __construct(array $config = [])
    {
        $this->builderId = uniqid('state_builder_', true);
        $this->config = array_merge([
            'default_cash_flow' => 100000,
            'default_inventory_health' => 0.8,
            'default_sales_velocity' => 1.0,
            'default_supplier_reliability' => 0.9,
            'default_market_demand' => 1.0,
        ], $config);
        $this->metadata = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getBuilderId(): string
    {
        return $this->builderId;
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function addMetadata(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function build(array $signals): CompanyState
    {
        Log::info("[StateBuilder] Building company state", [
            'builder_id' => $this->builderId,
            'signal_count' => count($signals),
        ]);

        $cashFlow = $this->calculateCashFlow($signals);
        $inventoryHealth = $this->calculateInventoryHealth($signals);
        $salesVelocity = $this->calculateSalesVelocity($signals);
        $supplierReliability = $this->calculateSupplierReliability($signals);
        $marketDemand = $this->calculateMarketDemand($signals);
        $riskMode = $this->determineRiskMode($cashFlow, $inventoryHealth);

        $state = CompanyState::make([
            'cash_flow' => $cashFlow,
            'inventory_health' => $inventoryHealth,
            'sales_velocity' => $salesVelocity,
            'supplier_reliability' => $supplierReliability,
            'market_demand' => $marketDemand,
            'risk_mode' => $riskMode,
            'raw_data' => $signals,
        ]);

        $this->metadata['built_at'] = Carbon::now()->toDateTimeString();
        $this->metadata['state'] = $state->toArray();

        Log::info("[StateBuilder] Company state built", [
            'state_id' => $state->getStateId(),
            'health_score' => $state->getHealthScore(),
        ]);

        return $state;
    }

    protected function calculateCashFlow(array $signals): float
    {
        $cashFlow = $signals['cash_flow'] ?? $this->config['default_cash_flow'];
        $sales = $signals['total_sales'] ?? 0;
        $expenses = $signals['total_expenses'] ?? 0;

        return $cashFlow + $sales - $expenses;
    }

    protected function calculateInventoryHealth(array $signals): float
    {
        $inventoryHealth = $signals['inventory_health'] ?? $this->config['default_inventory_health'];
        $lowStockCount = $signals['low_stock_count'] ?? 0;
        $totalProducts = $signals['total_products'] ?? 100;

        if ($totalProducts > 0) {
            $stockoutRatio = $lowStockCount / $totalProducts;
            $inventoryHealth = 1 - $stockoutRatio;
        }

        return max(0, min(1, $inventoryHealth));
    }

    protected function calculateSalesVelocity(array $signals): float
    {
        $salesVelocity = $signals['sales_velocity'] ?? $this->config['default_sales_velocity'];
        $currentSales = $signals['current_week_sales'] ?? 100;
        $previousSales = $signals['previous_week_sales'] ?? 100;

        if ($previousSales > 0) {
            $salesVelocity = $currentSales / $previousSales;
        }

        return max(0.5, min(2.0, $salesVelocity));
    }

    protected function calculateSupplierReliability(array $signals): float
    {
        $supplierReliability = $signals['supplier_reliability'] ?? $this->config['default_supplier_reliability'];
        $onTimeDeliveries = $signals['on_time_deliveries'] ?? 90;
        $totalDeliveries = $signals['total_deliveries'] ?? 100;

        if ($totalDeliveries > 0) {
            $supplierReliability = $onTimeDeliveries / $totalDeliveries;
        }

        return max(0.5, min(1.0, $supplierReliability));
    }

    protected function calculateMarketDemand(array $signals): float
    {
        $marketDemand = $signals['market_demand'] ?? $this->config['default_market_demand'];
        $searchVolume = $signals['search_volume'] ?? 1.0;
        $socialMentions = $signals['social_mentions'] ?? 1.0;

        $marketDemand = ($searchVolume + $socialMentions) / 2;

        return max(0.5, min(2.0, $marketDemand));
    }

    protected function determineRiskMode(float $cashFlow, float $inventoryHealth): bool
    {
        $cashFlowRisk = $cashFlow < 50000;
        $inventoryRisk = $inventoryHealth < 0.5;

        return $cashFlowRisk || $inventoryRisk;
    }

    public function fromProcurementContext(ProcurementContext $context): CompanyState
    {
        $signals = [
            'cash_flow' => $context->getCashAvailable(),
            'inventory_health' => $context->isLowStock() ? 0.3 : 0.8,
            'sales_velocity' => 1.0,
            'supplier_reliability' => 0.9,
            'market_demand' => 1.0,
            'product_id' => $context->getProductId(),
            'product_name' => $context->getProductName(),
        ];

        return $this->build($signals);
    }

    public function toArray(): array
    {
        return [
            'builder_id' => $this->builderId,
            'config' => $this->config,
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【State Builder】\n";
        $text .= "Builder ID: {$this->builderId}\n";
        $text .= "Default Cash Flow: ¥{$this->config['default_cash_flow']}\n";
        $text .= "Default Inventory Health: " . ($this->config['default_inventory_health'] * 100) . "%\n";
        $text .= "Default Sales Velocity: " . ($this->config['default_sales_velocity'] * 100) . "%\n";
        $text .= "Default Supplier Reliability: " . ($this->config['default_supplier_reliability'] * 100) . "%\n";
        $text .= "Default Market Demand: " . ($this->config['default_market_demand'] * 100) . "%\n";
        return $text;
    }
}
