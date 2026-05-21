<?php

namespace App\AI\Reality\Connectors;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ShopifyConnector
{
    protected string $connectorId;
    protected array $config;
    protected array $orders;
    protected float $revenue;
    protected Carbon $syncedAt;

    public function __construct(array $config = [])
    {
        $this->connectorId = uniqid('shopify_connector_', true);
        $this->config = array_merge([
            'api_key' => env('SHOPIFY_API_KEY', ''),
            'api_secret' => env('SHOPIFY_API_SECRET', ''),
            'shop_url' => env('SHOPIFY_SHOP_URL', ''),
            'mock_mode' => true,
        ], $config);
        $this->orders = [];
        $this->revenue = 0.0;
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
        Log::info("[ShopifyConnector] Starting sync", [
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
        $this->orders = $this->generateMockOrders();
        $this->revenue = array_sum(array_column($this->orders, 'total'));
        $this->syncedAt = Carbon::now();

        $result = [
            'connector_id' => $this->connectorId,
            'mode' => 'mock',
            'synced_at' => $this->syncedAt->toDateTimeString(),
            'orders' => $this->orders,
            'revenue' => $this->revenue,
            'order_count' => count($this->orders),
        ];

        Log::info("[ShopifyConnector] Mock sync complete", $result);

        return $result;
    }

    protected function syncReal(): array
    {
        Log::warning("[ShopifyConnector] Real sync not implemented yet");

        return [
            'connector_id' => $this->connectorId,
            'mode' => 'real',
            'status' => 'not_implemented',
            'synced_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function generateMockOrders(): array
    {
        $orders = [];
        $orderCount = rand(5, 20);

        for ($i = 0; $i < $orderCount; $i++) {
            $orders[] = [
                'id' => uniqid('order_', true),
                'order_number' => '#' . rand(1000, 9999),
                'customer' => 'Customer ' . ($i + 1),
                'items' => $this->generateMockOrderItems(),
                'total' => round(rand(100, 1000) + (mt_rand() / mt_getrandmax()) * 500, 2),
                'status' => ['paid', 'shipped', 'delivered'][array_rand(['paid', 'shipped', 'delivered'])],
                'created_at' => Carbon::now()->subDays(rand(0, 30))->toDateTimeString(),
            ];
        }

        return $orders;
    }

    protected function generateMockOrderItems(): array
    {
        $items = [];
        $itemCount = rand(1, 5);

        for ($i = 0; $i < $itemCount; $i++) {
            $items[] = [
                'sku' => 'SKU-' . rand(1000, 9999),
                'name' => 'Product ' . ($i + 1),
                'quantity' => rand(1, 10),
                'price' => round(rand(20, 200) + (mt_rand() / mt_getrandmax()) * 50, 2),
            ];
        }

        return $items;
    }

    public function getOrders(): array
    {
        return $this->orders;
    }

    public function getRevenue(): float
    {
        return $this->revenue;
    }

    public function toArray(): array
    {
        return [
            'connector_id' => $this->connectorId,
            'config' => $this->config,
            'orders' => $this->orders,
            'revenue' => $this->revenue,
            'synced_at' => $this->syncedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Shopify Connector】\n";
        $text .= "Connector ID: {$this->connectorId}\n";
        $text .= "Mode: " . ($this->config['mock_mode'] ? 'Mock' : 'Real') . "\n";
        $text .= "Orders: " . count($this->orders) . "\n";
        $text .= "Revenue: ¥" . number_format($this->revenue, 2) . "\n";

        return $text;
    }
}
