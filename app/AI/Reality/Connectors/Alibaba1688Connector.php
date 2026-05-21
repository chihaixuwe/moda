<?php

namespace App\AI\Reality\Connectors;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class Alibaba1688Connector
{
    protected string $connectorId;
    protected array $config;
    protected array $purchases;
    protected float $totalSpent;
    protected Carbon $syncedAt;

    public function __construct(array $config = [])
    {
        $this->connectorId = uniqid('1688_connector_', true);
        $this->config = array_merge([
            'app_key' => env('ALIBABA_APP_KEY', ''),
            'app_secret' => env('ALIBABA_APP_SECRET', ''),
            'mock_mode' => true,
        ], $config);
        $this->purchases = [];
        $this->totalSpent = 0.0;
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
        Log::info("[Alibaba1688Connector] Starting sync", [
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
        $this->purchases = $this->generateMockPurchases();
        $this->totalSpent = array_sum(array_column($this->purchases, 'total'));
        $this->syncedAt = Carbon::now();

        $result = [
            'connector_id' => $this->connectorId,
            'mode' => 'mock',
            'synced_at' => $this->syncedAt->toDateTimeString(),
            'purchases' => $this->purchases,
            'total_spent' => $this->totalSpent,
            'purchase_count' => count($this->purchases),
        ];

        Log::info("[Alibaba1688Connector] Mock sync complete", $result);

        return $result;
    }

    protected function syncReal(): array
    {
        Log::warning("[Alibaba1688Connector] Real sync not implemented yet");

        return [
            'connector_id' => $this->connectorId,
            'mode' => 'real',
            'status' => 'not_implemented',
            'synced_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function generateMockPurchases(): array
    {
        $purchases = [];
        $purchaseCount = rand(3, 10);

        for ($i = 0; $i < $purchaseCount; $i++) {
            $purchases[] = [
                'id' => uniqid('purchase_', true),
                'purchase_number' => 'PO-' . rand(1000, 9999),
                'supplier' => 'Supplier ' . ($i + 1),
                'items' => $this->generateMockPurchaseItems(),
                'total' => round(rand(1000, 10000) + (mt_rand() / mt_getrandmax()) * 5000, 2),
                'status' => ['pending', 'confirmed', 'shipped', 'delivered'][array_rand(['pending', 'confirmed', 'shipped', 'delivered'])],
                'created_at' => Carbon::now()->subDays(rand(0, 30))->toDateTimeString(),
            ];
        }

        return $purchases;
    }

    protected function generateMockPurchaseItems(): array
    {
        $items = [];
        $itemCount = rand(1, 3);

        for ($i = 0; $i < $itemCount; $i++) {
            $items[] = [
                'sku' => 'SKU-' . rand(1000, 9999),
                'name' => 'Product ' . ($i + 1),
                'quantity' => rand(50, 500),
                'unit_price' => round(rand(10, 100) + (mt_rand() / mt_getrandmax()) * 50, 2),
            ];
        }

        return $items;
    }

    public function getPurchases(): array
    {
        return $this->purchases;
    }

    public function getTotalSpent(): float
    {
        return $this->totalSpent;
    }

    public function toArray(): array
    {
        return [
            'connector_id' => $this->connectorId,
            'config' => $this->config,
            'purchases' => $this->purchases,
            'total_spent' => $this->totalSpent,
            'synced_at' => $this->syncedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【1688 Connector】\n";
        $text .= "Connector ID: {$this->connectorId}\n";
        $text .= "Mode: " . ($this->config['mock_mode'] ? 'Mock' : 'Real') . "\n";
        $text .= "Purchases: " . count($this->purchases) . "\n";
        $text .= "Total Spent: ¥" . number_format($this->totalSpent, 2) . "\n";

        return $text;
    }
}
