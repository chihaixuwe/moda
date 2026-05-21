<?php

namespace App\AI\Reality\Core;

use Carbon\Carbon;

class WorldState
{
    protected string $stateId;
    protected array $shopifyData;
    protected array $erpData;
    protected array $alibabaData;
    protected array $mergedData;
    protected Carbon $updatedAt;

    public function __construct(array $data = [])
    {
        $this->stateId = uniqid('world_state_', true);
        $this->shopifyData = $data['shopify'] ?? [];
        $this->erpData = $data['erp'] ?? [];
        $this->alibabaData = $data['alibaba'] ?? [];
        $this->mergedData = [];
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $data = []): self
    {
        return new self($data);
    }

    public function getStateId(): string
    {
        return $this->stateId;
    }

    public function getShopifyData(): array
    {
        return $this->shopifyData;
    }

    public function getERPData(): array
    {
        return $this->erpData;
    }

    public function getAlibabaData(): array
    {
        return $this->alibabaData;
    }

    public function getMergedData(): array
    {
        return $this->mergedData;
    }

    public function getUpdatedAt(): Carbon
    {
        return $this->updatedAt;
    }

    public function mergeShopifyData(array $data): self
    {
        $this->shopifyData = array_merge($this->shopifyData, $data);
        $this->updateMergedData();
        return $this;
    }

    public function mergeERPData(array $data): self
    {
        $this->erpData = array_merge($this->erpData, $data);
        $this->updateMergedData();
        return $this;
    }

    public function mergeAlibabaData(array $data): self
    {
        $this->alibabaData = array_merge($this->alibabaData, $data);
        $this->updateMergedData();
        return $this;
    }

    protected function updateMergedData(): void
    {
        $this->mergedData = array_merge_recursive(
            $this->shopifyData,
            $this->erpData,
            $this->alibabaData
        );
        $this->updatedAt = Carbon::now();
    }

    public function getOrders(): array
    {
        return $this->shopifyData['orders'] ?? [];
    }

    public function getInventory(): array
    {
        return $this->erpData['inventory'] ?? [];
    }

    public function getPurchases(): array
    {
        return $this->alibabaData['purchases'] ?? [];
    }

    public function getRevenue(): float
    {
        return $this->shopifyData['revenue'] ?? 0.0;
    }

    public function getCosts(): float
    {
        return $this->erpData['costs'] ?? 0.0;
    }

    public function getProfit(): float
    {
        return $this->getRevenue() - $this->getCosts();
    }

    public function toArray(): array
    {
        return [
            'state_id' => $this->stateId,
            'shopify_data' => $this->shopifyData,
            'erp_data' => $this->erpData,
            'alibaba_data' => $this->alibabaData,
            'merged_data' => $this->mergedData,
            'revenue' => $this->getRevenue(),
            'costs' => $this->getCosts(),
            'profit' => $this->getProfit(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "  State ID: {$this->stateId}\n";
        $text .= "  Revenue: ¥" . number_format($this->getRevenue(), 2) . "\n";
        $text .= "  Costs: ¥" . number_format($this->getCosts(), 2) . "\n";
        $text .= "  Profit: ¥" . number_format($this->getProfit(), 2) . "\n";
        $text .= "  Orders: " . count($this->getOrders()) . "\n";
        $text .= "  Inventory Items: " . count($this->getInventory()) . "\n";
        $text .= "  Purchases: " . count($this->getPurchases()) . "\n";

        return $text;
    }
}
