<?php

namespace App\AI\RealityIO;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MarketDataConnector
{
    protected string $connectorId;
    protected array $config;
    protected array $prices;
    protected array $marketData;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->connectorId = uniqid('market_connector_', true);
        $this->config = array_merge([
            'mock_mode' => true,
            'market_api_url' => env('MARKET_API_URL', ''),
        ], $config);
        $this->prices = [];
        $this->marketData = [];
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
        Log::info("[MarketDataConnector] Executing market intent", [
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
            'get_prices' => $this->getPricesMock($intent),
            'get_market_trends' => $this->getMarketTrendsMock(),
            'update_pricing' => $this->updatePricingMock($intent),
            default => throw new \Exception("Unknown market action: " . ($intent['action'] ?? 'unknown')),
        };
    }

    protected function executeReal(array $intent): array
    {
        Log::warning("[MarketDataConnector] Real market execution not implemented yet");

        return [
            'status' => 'not_implemented',
            'connector_id' => $this->connectorId,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function getPricesMock(array $intent): array
    {
        $products = $intent['products'] ?? [];

        if (empty($products)) {
            $products = ['SKU-1001', 'SKU-1002', 'SKU-1003'];
        }

        $prices = [];
        foreach ($products as $sku) {
            $basePrice = rand(50, 500);
            $variance = (mt_rand() / mt_getrandmax() - 0.5) * 0.2;
            $prices[] = [
                'sku' => $sku,
                'price' => round($basePrice * (1 + $variance), 2),
                'currency' => 'CNY',
                'last_updated' => Carbon::now()->toDateTimeString(),
            ];
        }

        $this->prices = array_merge($this->prices, $prices);
        $this->updatedAt = Carbon::now();

        $result = [
            'action' => 'get_prices',
            'status' => 'completed',
            'prices' => $prices,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[MarketDataConnector] Prices retrieved (mock)", $result);

        return $result;
    }

    protected function getMarketTrendsMock(): array
    {
        $trends = [
            [
                'category' => 'electronics',
                'trend' => 'up',
                'change_percent' => round(rand(1, 15) + (mt_rand() / mt_getrandmax()), 1),
                'volume' => rand(10000, 100000),
            ],
            [
                'category' => 'apparel',
                'trend' => 'stable',
                'change_percent' => round((mt_rand() / mt_getrandmax() - 0.5) * 10, 1),
                'volume' => rand(50000, 200000),
            ],
            [
                'category' => 'home_goods',
                'trend' => 'down',
                'change_percent' => round(-rand(1, 10) - (mt_rand() / mt_getrandmax()), 1),
                'volume' => rand(30000, 150000),
            ],
        ];

        $this->marketData['trends'] = $trends;
        $this->updatedAt = Carbon::now();

        $result = [
            'action' => 'get_market_trends',
            'status' => 'completed',
            'trends' => $trends,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[MarketDataConnector] Market trends retrieved (mock)", $result);

        return $result;
    }

    protected function updatePricingMock(array $intent): array
    {
        $sku = $intent['sku'] ?? 'unknown';
        $newPrice = $intent['new_price'] ?? 0;

        $result = [
            'action' => 'update_pricing',
            'status' => 'completed',
            'sku' => $sku,
            'new_price' => $newPrice,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[MarketDataConnector] Pricing updated (mock)", $result);

        return $result;
    }

    public function fetch(): array
    {
        return [
            'prices' => $this->prices,
            'market_data' => $this->marketData,
            'fetched_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function toArray(): array
    {
        return [
            'connector_id' => $this->connectorId,
            'config' => $this->config,
            'prices_count' => count($this->prices),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Market Data Connector】\n";
        $text .= "Connector ID: {$this->connectorId}\n";
        $text .= "Mode: " . ($this->config['mock_mode'] ? 'Mock' : 'Real') . "\n";
        $text .= "Prices: " . count($this->prices) . "\n";

        return $text;
    }
}
