<?php

namespace App\AI\Core;

use Carbon\Carbon;

class CompanyState
{
    public const MODE_OBSERVE = 'observe';
    public const MODE_ASSIST = 'assist';
    public const MODE_AUTONOMOUS = 'autonomous';

    protected string $stateId;
    protected string $mode;
    protected float $cashFlow;
    protected float $inventoryHealth;
    protected float $salesVelocity;
    protected float $supplierReliability;
    protected float $marketDemand;
    protected bool $riskMode;
    protected array $rawData;
    protected Carbon $createdAt;

    public function __construct(array $data = [])
    {
        $this->stateId = uniqid('company_state_', true);
        $this->mode = $data['mode'] ?? self::MODE_OBSERVE;
        $this->cashFlow = $data['cash_flow'] ?? 100000;
        $this->inventoryHealth = $data['inventory_health'] ?? 0.8;
        $this->salesVelocity = $data['sales_velocity'] ?? 1.0;
        $this->supplierReliability = $data['supplier_reliability'] ?? 0.9;
        $this->marketDemand = $data['market_demand'] ?? 1.0;
        $this->riskMode = $data['risk_mode'] ?? false;
        $this->rawData = $data['raw_data'] ?? [];
        $this->createdAt = Carbon::now();
    }

    public static function make(array $data = []): self
    {
        return new self($data);
    }

    public function getStateId(): string
    {
        return $this->stateId;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function setMode(string $mode): self
    {
        $this->mode = $mode;
        return $this;
    }

    public function isObserveMode(): bool
    {
        return $this->mode === self::MODE_OBSERVE;
    }

    public function isAssistMode(): bool
    {
        return $this->mode === self::MODE_ASSIST;
    }

    public function isAutonomousMode(): bool
    {
        return $this->mode === self::MODE_AUTONOMOUS;
    }

    public function getCashFlow(): float
    {
        return $this->cashFlow;
    }

    public function setCashFlow(float $cashFlow): self
    {
        $this->cashFlow = $cashFlow;
        return $this;
    }

    public function getInventoryHealth(): float
    {
        return $this->inventoryHealth;
    }

    public function setInventoryHealth(float $inventoryHealth): self
    {
        $this->inventoryHealth = $inventoryHealth;
        return $this;
    }

    public function getSalesVelocity(): float
    {
        return $this->salesVelocity;
    }

    public function setSalesVelocity(float $salesVelocity): self
    {
        $this->salesVelocity = $salesVelocity;
        return $this;
    }

    public function getSupplierReliability(): float
    {
        return $this->supplierReliability;
    }

    public function setSupplierReliability(float $supplierReliability): self
    {
        $this->supplierReliability = $supplierReliability;
        return $this;
    }

    public function getMarketDemand(): float
    {
        return $this->marketDemand;
    }

    public function setMarketDemand(float $marketDemand): self
    {
        $this->marketDemand = $marketDemand;
        return $this;
    }

    public function isRiskMode(): bool
    {
        return $this->riskMode;
    }

    public function setRiskMode(bool $riskMode): self
    {
        $this->riskMode = $riskMode;
        return $this;
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }

    public function setRawData(array $rawData): self
    {
        $this->rawData = $rawData;
        return $this;
    }

    public function getCreatedAt(): Carbon
    {
        return $this->createdAt;
    }

    public function getHealthScore(): float
    {
        $score = (
            $this->cashFlow / 100000 * 0.25 +
            $this->inventoryHealth * 0.25 +
            $this->salesVelocity * 0.20 +
            $this->supplierReliability * 0.15 +
            $this->marketDemand * 0.15
        );

        return max(0, min(1, $score));
    }

    public function isHealthy(): bool
    {
        return $this->getHealthScore() > 0.7;
    }

    public function isCritical(): bool
    {
        return $this->getHealthScore() < 0.4;
    }

    public function toArray(): array
    {
        return [
            'state_id' => $this->stateId,
            'mode' => $this->mode,
            'cash_flow' => $this->cashFlow,
            'inventory_health' => $this->inventoryHealth,
            'sales_velocity' => $this->salesVelocity,
            'supplier_reliability' => $this->supplierReliability,
            'market_demand' => $this->marketDemand,
            'risk_mode' => $this->riskMode,
            'health_score' => $this->getHealthScore(),
            'is_healthy' => $this->isHealthy(),
            'is_critical' => $this->isCritical(),
            'raw_data' => $this->rawData,
            'created_at' => $this->createdAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $modeIcon = $this->isObserveMode() ? '🟢' : ($this->isAssistMode() ? '🟡' : '🔴');
        $healthScore = round($this->getHealthScore() * 100, 1);
        $healthIcon = $this->isHealthy() ? '✅' : ($this->isCritical() ? '🚨' : '⚠️');

        $text = "【Company State】\n";
        $text .= "State ID: {$this->stateId}\n";
        $text .= "Mode: {$modeIcon} {$this->mode}\n";
        $text .= "Health Score: {$healthIcon} {$healthScore}%\n";
        $text .= "Cash Flow: ¥{$this->cashFlow}\n";
        $text .= "Inventory Health: " . round($this->inventoryHealth * 100, 1) . "%\n";
        $text .= "Sales Velocity: " . round($this->salesVelocity * 100, 1) . "%\n";
        $text .= "Supplier Reliability: " . round($this->supplierReliability * 100, 1) . "%\n";
        $text .= "Market Demand: " . round($this->marketDemand * 100, 1) . "%\n";
        $text .= "Risk Mode: " . ($this->riskMode ? 'Yes' : 'No') . "\n";
        $text .= "Healthy: " . ($this->isHealthy() ? 'Yes' : 'No') . "\n";
        $text .= "Critical: " . ($this->isCritical() ? 'Yes' : 'No') . "\n";

        return $text;
    }
}
