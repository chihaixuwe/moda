<?php

namespace App\AI\RealityIO;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ERPConnector
{
    protected string $connectorId;
    protected array $config;
    protected array $inventory;
    protected array $orders;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->connectorId = uniqid('erp_connector_', true);
        $this->config = array_merge([
            'mock_mode' => true,
            'api_url' => env('ERP_API_URL', ''),
            'api_key' => env('ERP_API_KEY', ''),
        ], $config);
        $this->inventory = [];
        $this->orders = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getConnectorId(): string
    {
        return $this->connectorId;
    }

    public function execute(array $intent): array
    {
        Log::info("[ERPConnector] Executing ERP intent", [
            'connector_id' => $this->connectorId,
            'action' => $intent['action'] ?? 'unknown',
        ]);

        if ($this->config['mock_mode']) {
            return $this->executeMock($intent);
        }

        return $this->executeReal($intent);
    }

    protected function executeMock(array $intent): array
    {
        return match ($intent['action'] ?? 'unknown') {
            'sync_inventory' => $this->syncInventoryMock(),
            'create_order' => $this->createOrderMock($intent),
            'update_stock' => $this->updateStockMock($intent),
            default => throw new \Exception("Unknown ERP action: " . ($intent['action'] ?? 'unknown')),
        };
    }

    protected function executeReal(array $intent): array
    {
        Log::warning("[ERPConnector] Real ERP execution not implemented yet");

        return [
            'status' => 'not_implemented',
            'connector_id' => $this->connectorId,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function syncInventoryMock(): array
    {
        $this->inventory = $this->generateMockInventory();

        $result = [
            'action' => 'sync_inventory',
            'status' => 'completed',
            'item_count' => count($this->inventory),
            'inventory' => $this->inventory,
            'synced_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[ERPConnector] Inventory synced (mock)", $result);

        return $result;
    }

    protected function createOrderMock(array $intent): array
    {
        $orderId = uniqid('order_', true);

        $order = [
            'id' => $orderId,
            'order_number' => 'PO-' . rand(10000, 99999),
            'items' => $intent['items'] ?? [],
            'total' => $intent['total'] ?? 0,
            'status' => 'created',
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->orders[] = $order;
        $this->updatedAt = Carbon::now();

        $result = [
            'action' => 'create_order',
            'status' => 'completed',
            'order' => $order,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[ERPConnector] Order created (mock)", $result);

        return $result;
    }

    protected function updateStockMock(array $intent): array
    {
        $sku = $intent['sku'] ?? 'unknown';
        $quantity = $intent['quantity'] ?? 0;

        $result = [
            'action' => 'update_stock',
            'status' => 'completed',
            'sku' => $sku,
            'quantity' => $quantity,
            'updated_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[ERPConnector] Stock updated (mock)", $result);

        return $result;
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
            ];
        }

        return $inventory;
    }

    public function fetch(): array
    {
        return [
            'inventory' => $this->inventory,
            'orders' => $this->orders,
            'fetched_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function toArray(): array
    {
        return [
            'connector_id' => $this->connectorId,
            'config' => $this->config,
            'inventory_count' => count($this->inventory),
            'orders_count' => count($this->orders),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【ERP Connector】\n";
        $text .= "Connector ID: {$this->connectorId}\n";
        $text .= "Mode: " . ($this->config['mock_mode'] ? 'Mock' : 'Real') . "\n";
        $text .= "Inventory Items: " . count($this->inventory) . "\n";
        $text .= "Orders: " . count($this->orders) . "\n";

        return $text;
    }
}
