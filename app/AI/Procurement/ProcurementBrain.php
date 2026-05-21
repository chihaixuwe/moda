<?php

namespace App\AI\Procurement;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ProcurementBrain
{
    protected string $brainId;
    protected array $inventoryState;
    protected array $salesData;
    protected array $cashflowState;
    protected array $productRanking;
    protected array $decisions;
    protected array $metadata;

    public function __construct()
    {
        $this->brainId = uniqid('procurement_brain_', true);
        $this->inventoryState = [];
        $this->salesData = [];
        $this->cashflowState = [];
        $this->productRanking = [];
        $this->decisions = [];
        $this->metadata = [];
    }

    public static function make(): self
    {
        return new self();
    }

    public function getBrainId(): string
    {
        return $this->brainId;
    }

    public function getInventoryState(): array
    {
        return $this->inventoryState;
    }

    public function setInventoryState(array $inventoryState): self
    {
        $this->inventoryState = $inventoryState;
        return $this;
    }

    public function getSalesData(): array
    {
        return $this->salesData;
    }

    public function setSalesData(array $salesData): self
    {
        $this->salesData = $salesData;
        return $this;
    }

    public function getCashflowState(): array
    {
        return $this->cashflowState;
    }

    public function setCashflowState(array $cashflowState): self
    {
        $this->cashflowState = $cashflowState;
        return $this;
    }

    public function getProductRanking(): array
    {
        return $this->productRanking;
    }

    public function setProductRanking(array $productRanking): self
    {
        $this->productRanking = $productRanking;
        return $this;
    }

    public function getDecisions(): array
    {
        return $this->decisions;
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

    public function analyze(): array
    {
        $this->decisions = [];
        $this->metadata = [];

        Log::info("[ProcurementBrain] Starting analysis", [
            'brain_id' => $this->brainId,
        ]);

        foreach ($this->inventoryState as $productId => $product) {
            $decision = $this->analyzeProduct($productId, $product);
            if ($decision) {
                $this->decisions[] = $decision;
            }
        }

        $this->decisions = $this->prioritizeDecisions($this->decisions);

        $this->metadata['analyzed_at'] = Carbon::now()->toDateTimeString();
        $this->metadata['decision_count'] = count($this->decisions);

        Log::info("[ProcurementBrain] Analysis complete", [
            'brain_id' => $this->brainId,
            'decision_count' => count($this->decisions),
        ]);

        return [
            'brain_id' => $this->brainId,
            'decisions' => $this->decisions,
            'metadata' => $this->metadata,
        ];
    }

    protected function analyzeProduct(string $productId, array $product): ?array
    {
        $productName = $product['product_name'] ?? 'Unknown Product';
        $currentStock = $product['current_quantity'] ?? 0;
        $safetyStock = $product['safety_stock'] ?? 100;
        $reorderPoint = $product['reorder_point'] ?? 200;
        $dailySales = $this->getDailySales($productId);
        $daysOfStock = $dailySales > 0 ? $currentStock / $dailySales : 999;

        Log::info("[ProcurementBrain] Analyzing product", [
            'product_id' => $productId,
            'product_name' => $productName,
            'current_stock' => $currentStock,
            'safety_stock' => $safetyStock,
            'daily_sales' => $dailySales,
            'days_of_stock' => $daysOfStock,
        ]);

        if ($currentStock < $safetyStock) {
            return $this->createUrgentDecision($productId, $product, $dailySales, $daysOfStock);
        }

        if ($currentStock < $reorderPoint) {
            return $this->createReorderDecision($productId, $product, $dailySales, $daysOfStock);
        }

        if ($daysOfStock < 14) {
            return $this->createLowStockWarning($productId, $product, $dailySales, $daysOfStock);
        }

        return null;
    }

    protected function createUrgentDecision(string $productId, array $product, float $dailySales, float $daysOfStock): array
    {
        $productName = $product['product_name'] ?? 'Unknown Product';
        $currentStock = $product['current_quantity'] ?? 0;
        $safetyStock = $product['safety_stock'] ?? 100;

        $targetQuantity = max(
            $safetyStock * 2,
            $dailySales * 30
        );

        $quantityToOrder = max(0, $targetQuantity - $currentStock);

        $stockoutRisk = $this->calculateStockoutRisk($currentStock, $dailySales);

        return [
            'decision_id' => uniqid('decision_', true),
            'product_id' => $productId,
            'product_name' => $productName,
            'type' => 'urgent_restock',
            'urgency' => 'HIGH',
            'current_stock' => $currentStock,
            'safety_stock' => $safetyStock,
            'daily_sales' => $dailySales,
            'days_of_stock' => $daysOfStock,
            'quantity_to_order' => $quantityToOrder,
            'target_quantity' => $targetQuantity,
            'stockout_risk' => $stockoutRisk,
            'reason' => '库存低于安全库存，紧急补货',
            'created_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function createReorderDecision(string $productId, array $product, float $dailySales, float $daysOfStock): array
    {
        $productName = $product['product_name'] ?? 'Unknown Product';
        $currentStock = $product['current_quantity'] ?? 0;
        $reorderPoint = $product['reorder_point'] ?? 200;

        $targetQuantity = max(
            $reorderPoint * 1.5,
            $dailySales * 21
        );

        $quantityToOrder = max(0, $targetQuantity - $currentStock);

        $stockoutRisk = $this->calculateStockoutRisk($currentStock, $dailySales);

        return [
            'decision_id' => uniqid('decision_', true),
            'product_id' => $productId,
            'product_name' => $productName,
            'type' => 'reorder',
            'urgency' => 'MEDIUM',
            'current_stock' => $currentStock,
            'reorder_point' => $reorderPoint,
            'daily_sales' => $dailySales,
            'days_of_stock' => $daysOfStock,
            'quantity_to_order' => $quantityToOrder,
            'target_quantity' => $targetQuantity,
            'stockout_risk' => $stockoutRisk,
            'reason' => '库存低于补货点，建议补货',
            'created_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function createLowStockWarning(string $productId, array $product, float $dailySales, float $daysOfStock): array
    {
        $productName = $product['product_name'] ?? 'Unknown Product';
        $currentStock = $product['current_quantity'] ?? 0;

        $stockoutRisk = $this->calculateStockoutRisk($currentStock, $dailySales);

        return [
            'decision_id' => uniqid('decision_', true),
            'product_id' => $productId,
            'product_name' => $productName,
            'type' => 'low_stock_warning',
            'urgency' => 'LOW',
            'current_stock' => $currentStock,
            'daily_sales' => $dailySales,
            'days_of_stock' => $daysOfStock,
            'stockout_risk' => $stockoutRisk,
            'reason' => '库存天数低于14天，请注意监控',
            'created_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function getDailySales(string $productId): float
    {
        $sales = $this->salesData[$productId] ?? [];
        $totalSales = 0;
        $days = count($sales);

        if ($days === 0) {
            return 10;
        }

        foreach ($sales as $day) {
            $totalSales += $day['quantity'] ?? 0;
        }

        return round($totalSales / $days, 1);
    }

    protected function calculateStockoutRisk(float $currentStock, float $dailySales): float
    {
        if ($dailySales <= 0) {
            return 0;
        }

        $daysOfStock = $currentStock / $dailySales;

        if ($daysOfStock < 3) {
            return 0.95;
        } elseif ($daysOfStock < 7) {
            return 0.75;
        } elseif ($daysOfStock < 14) {
            return 0.5;
        } elseif ($daysOfStock < 21) {
            return 0.25;
        }

        return 0.1;
    }

    protected function prioritizeDecisions(array $decisions): array
    {
        usort($decisions, function ($a, $b) {
            $urgencyOrder = ['HIGH' => 3, 'MEDIUM' => 2, 'LOW' => 1];
            $urgencyA = $urgencyOrder[$a['urgency'] ?? 'LOW'] ?? 0;
            $urgencyB = $urgencyOrder[$b['urgency'] ?? 'LOW'] ?? 0;

            if ($urgencyB !== $urgencyA) {
                return $urgencyB - $urgencyA;
            }

            $riskA = $a['stockout_risk'] ?? 0;
            $riskB = $b['stockout_risk'] ?? 0;

            return $riskB <=> $riskA;
        });

        return $decisions;
    }

    public function toArray(): array
    {
        return [
            'brain_id' => $this->brainId,
            'decision_count' => count($this->decisions),
            'decisions' => $this->decisions,
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Procurement Brain】\n";
        $text .= "Brain ID: {$this->brainId}\n";
        $text .= "决策数量: " . count($this->decisions) . "\n";

        if (count($this->decisions) > 0) {
            $text .= "\n决策列表:\n";
            foreach ($this->decisions as $index => $decision) {
                $num = $index + 1;
                $productName = $decision['product_name'] ?? 'Unknown';
                $type = $decision['type'] ?? 'unknown';
                $urgency = $decision['urgency'] ?? 'LOW';
                $quantity = $decision['quantity_to_order'] ?? 0;
                $urgencyIcon = $urgency === 'HIGH' ? '🔴' : ($urgency === 'MEDIUM' ? '🟡' : '🟢');

                $text .= "\n  {$urgencyIcon} [{$num}] {$productName} ({$type})\n";
                $text .= "      紧急程度: {$urgency}\n";
                if ($quantity > 0) {
                    $text .= "      建议采购: {$quantity}\n";
                }
            }
        }

        return $text;
    }
}
