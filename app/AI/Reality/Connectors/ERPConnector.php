<?php

namespace App\AI\Reality\Connectors;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ERPConnector
{
    protected string $connectorId;
    protected array $config;
    protected array $inventory;
    protected float $costs;
    protected Carbon $syncedAt;

    public function __construct(array $config = [])
    {
        $this->connectorId = uniqid('erp_connector_', true);
        $this->config = array_merge([
            'api_url' => env('ERP_API_URL', ''),
            'api_key' => env('ERP_API_KEY', ''),
            'mock_mode' => true,
        ], $config);
        $this->inventory = [];
        $this->costs = 0.0;
        $this->syncedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getConnectorId(): string
    {
        return $this->connectorId;
    }

    public function sync(): array
    {
        Log::info("[ERPConnector] Starting sync", [
            'connector_id' => $this->connectorId,
            'mock_mode' => $this->config['mock_mode'],
        ]);

        if ($this->config['mock_mode']) {
            return $this->syncMock();
        }

        return $this->syncReal();
    }

    protected function syncMock(): array
    {
        $this->inventory = $this->generateMockInventory();
        $this->costs = array_sum(array_map(function ($item) {
            return $item['quantity'] * $item['unit_cost'];
        }, $this->inventory));
        $this->syncedAt = Carbon::now();

        $result = [
            'connector_id' => $this->connectorId,
            'mode' => 'mock',
            'synced_at' => $this->syncedAt->toDateTimeString(),
            'inventory' => $this->inventory,
            'costs' => $this->costs,
            'item_count' => count($this->inventory),
        ];

        Log::info("[ERPConnector] Mock sync complete", $result);

        return $result;
    }

    protected function syncReal(): array
    {
        Log::warning("[ERPConnector] Real sync not implemented yet");

        return [
            'connector_id' => $this->connectorId,
            'mode' => 'real',
            'status' => 'not_implemented',
            'synced_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function generateMockInventory(): array
    {
        $inventory = [];
        $itemCount = rand(20, 50);

        for ($i = 0; $i < $itemCount; $i++) {
            $inventory[] = [
                'sku' => 'SKU-' . rand(1000, 9999),
                'name' => 'Product ' . ($i + 1),
                'quantity' => rand(10, 500),
                'unit_cost' => round(rand(10, 100) + (mt_rand() / mt_getrandmax()) * 50, 2),
                'reorder_point' => rand(50, 200),
                'safety_stock' => rand(100, 300),
                'last_updated' => Carbon::now()->subDays(rand(0, 7))->toDateTimeString(),
            ];
        }

        return $inventory;
    }

    public function getInventory(): array
    {
        return $this->inventory;
    }

    public function getCosts(): float
    {
        return $this->costs;
    }

    public function toArray(): array
    {
        return [
            'connector_id' => $this->connectorId,
            'config' => $this->config,
            'inventory' => $this->inventory,
            'costs' => $this->costs,
            'synced_at' => $this->syncedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【ERP Connector】\n";
        $text .= "Connector ID: {$this->connectorId}\n";
        $text .= "Mode: " . ($this->config['mock_mode'] ? 'Mock' : 'Real') . "\n";
        $text .= "Inventory Items: " . count($this->inventory) . "\n";
        $text .= "Total Costs: ¥" . number_format($this->costs, 2) . "\n";

        return $text;
    }
}
