<?php

namespace App\AI\MetaCivilization\Economy;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class PlanetaryResourceBalancer
{
    protected string $balancerId;
    protected array $resourceState;
    protected array $balanceHistory;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->balancerId = uniqid('planetary_resource_balancer_', true);
        $this->config = array_merge([
            'balance_threshold' => 0.1,
            'max_adjustment' => 0.25,
        ], $config);
        $this->resourceState = [];
        $this->balanceHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function registerResource(string $resource, array $metrics): array
    {
        $this->resourceState[$resource] = array_merge(['resource' => $resource, 'registered_at' => Carbon::now()->toDateTimeString()], $metrics);
        $this->updatedAt = Carbon::now();

        return $this->resourceState[$resource];
    }

    public function rebalance(array $resourceTargets): array
    {
        $adjustments = [];
        foreach ($resourceTargets as $resource => $target) {
            $current = $this->resourceState[$resource]['availability'] ?? 0;
            $difference = $target - $current;
            $adjustment = max(-$this->config['max_adjustment'], min($difference, $this->config['max_adjustment']));

            $this->resourceState[$resource]['availability'] = $current + $adjustment;
            $adjustmentRecord = [
                'resource' => $resource,
                'target' => $target,
                'current' => $current,
                'adjustment' => $adjustment,
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];

            $adjustments[] = $adjustmentRecord;
            $this->balanceHistory[] = $adjustmentRecord;
        }

        $this->updatedAt = Carbon::now();
        Log::info('[PlanetaryResourceBalancer] Resource rebalance', ['adjustments' => $adjustments]);

        return $adjustments;
    }

    public function getResourceState(): array
    {
        return $this->resourceState;
    }

    public function getBalanceHistory(): array
    {
        return $this->balanceHistory;
    }

    public function toArray(): array
    {
        return [
            'balancer_id' => $this->balancerId,
            'config' => $this->config,
            'resource_state' => $this->resourceState,
            'balance_history' => $this->balanceHistory,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Planetary Resource Balancer】\n";
        $text .= "Balancer ID: {$this->balancerId}\n";
        $text .= "Resources Monitored: " . count($this->resourceState) . "\n";
        $text .= "🌐 Purpose: 行星级资源平衡器 - 自动调节供需与资源分配\n";

        return $text;
    }
}
