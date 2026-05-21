<?php

namespace App\AI\BusinessOS\Data;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class InventoryDataService
{
    protected string $serviceId;
    protected array $config;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->serviceId = uniqid('inventory_data_', true);
        $this->config = array_merge([
            'data_source' => 'database',
            'cache_ttl' => 1800,
        ], $config);
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getServiceId(): string
    {
        return $this->serviceId;
    }

    public function collect(): array
    {
        Log::info("[InventoryDataService] Collecting inventory data", [
            'service_id' => $this->serviceId,
        ]);

        $inventoryData = [
            'collected_at' => Carbon::now()->toDateTimeString(),
            'stock_levels' => $this->getStockLevels(),
            'turnover_rates' => $this->getTurnoverRates(),
            'reorder_points' => $this->getReorderPoints(),
            'overstock_items' => $this->getOverstockItems(),
            'out_of_stock_items' => $this->getOutOfStockItems(),
        ];

        $this->updatedAt = Carbon::now();

        Log::info("[InventoryDataService] Inventory data collected", [
            'total_stock' => array_sum($inventoryData['stock_levels']),
            'out_of_stock_count' => count($inventoryData['out_of_stock_items']),
        ]);

        return $inventoryData;
    }

    protected function getStockLevels(): array
    {
        return [
            'SKU001' => 150 + mt_rand(-50, 50),
            'SKU002' => 80 + mt_rand(-30, 30),
            'SKU003' => 200 + mt_rand(-70, 70),
            'SKU004' => 50 + mt_rand(-20, 20),
            'SKU005' => 300 + mt_rand(-100, 100),
        ];
    }

    protected function getTurnoverRates(): array
    {
        return [
            'SKU001' => 2.5 + (mt_rand(-50, 50) / 100),
            'SKU002' => 1.8 + (mt_rand(-50, 50) / 100),
            'SKU003' => 3.2 + (mt_rand(-50, 50) / 100),
            'SKU004' => 1.2 + (mt_rand(-50, 50) / 100),
            'SKU005' => 4.0 + (mt_rand(-50, 50) / 100),
        ];
    }

    protected function getReorderPoints(): array
    {
        return [
            'SKU001' => 100,
            'SKU002' => 50,
            'SKU003' => 150,
            'SKU004' => 30,
            'SKU005' => 200,
        ];
    }

    protected function getOverstockItems(): array
    {
        $stockLevels = $this->getStockLevels();
        $overstock = [];

        foreach ($stockLevels as $sku => $level) {
            if ($level > 250) {
                $overstock[] = $sku;
            }
        }

        return $overstock;
    }

    protected function getOutOfStockItems(): array
    {
        $stockLevels = $this->getStockLevels();
        $outOfStock = [];

        foreach ($stockLevels as $sku => $level) {
            if ($level < 30) {
                $outOfStock[] = $sku;
            }
        }

        return $outOfStock;
    }

    public function toArray(): array
    {
        return [
            'service_id' => $this->serviceId,
            'config' => $this->config,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        return "【Inventory Data Service】\n" .
               "Service ID: {$this->serviceId}\n" .
               "Data Source: {$this->config['data_source']}\n";
    }
}
