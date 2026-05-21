<?php

namespace App\AI\Inventory\Services;

use App\AI\Core\BaseAIManager;
use App\AI\Core\DataEngine\DataEngine;
use App\AI\Core\DecisionEngine\DecisionEngine;
use App\AI\Core\DecisionEngine\DecisionPriority;
use App\AI\Core\DecisionEngine\DecisionRiskAnalyzer;
use App\AI\Core\DecisionEngine\DecisionResult;
use App\AI\Memory\MemoryEngine;

class InventoryAIManager extends BaseAIManager
{
    protected ?DataEngine $dataEngine;
    protected ?MemoryEngine $memoryEngine;
    protected ?int $tenantId;

    public function __construct(?int $tenantId = null, ?DataEngine $dataEngine = null, ?MemoryEngine $memoryEngine = null)
    {
        $this->tenantId = $tenantId;
        $this->dataEngine = $dataEngine;
        $this->memoryEngine = $memoryEngine;
    }

    public function setDataEngine(DataEngine $dataEngine): self
    {
        $this->dataEngine = $dataEngine;
        return $this;
    }

    public function setMemoryEngine(MemoryEngine $memoryEngine): self
    {
        $this->memoryEngine = $memoryEngine;
        return $this;
    }

    public function analyze(): array
    {
        $engine = DecisionEngine::inventory($this->tenantId);

        if ($this->dataEngine) {
            $engine->setDataEngine($this->dataEngine);
        }

        $lowStockCount = 0;
        $decisions = new DecisionResult($this->tenantId);

        if ($this->dataEngine) {
            $inventoryStats = $this->dataEngine->inventory()->getInventoryStats();
            $lowStockItems = $inventoryStats['low_stock_items'] ?? [];
            $lowStockCount = count($lowStockItems);

            foreach ($lowStockItems as $item) {
                $productName = $item['product_name'] ?? '未知商品';
                $warehouseName = $item['warehouse_name'] ?? '未知仓库';
                $currentQty = $item['current_quantity'] ?? 0;
                $reorderPoint = $item['reorder_point'] ?? 0;
                $gap = $item['gap'] ?? 0;

                $risk = DecisionRiskAnalyzer::analyzeInventoryRisk(
                    $currentQty,
                    $item['safety_stock'] ?? 0,
                    $reorderPoint,
                    5
                );

                $confidence = $this->calculateConfidence($currentQty, $reorderPoint, $gap);

                $decision = $engine
                    ->decision('auto_restock')
                    ->priority($currentQty <= 0 ? DecisionPriority::CRITICAL : DecisionPriority::HIGH)
                    ->confidence($confidence)
                    ->risk($risk)
                    ->reason("{$productName} ({$warehouseName}) 库存不足：当前 {$currentQty}，补货点 {$reorderPoint}，缺口 {$gap}")
                    ->recommendedAction('创建采购单')
                    ->meta([
                        'product_id' => $item['product_id'] ?? null,
                        'warehouse_id' => $item['warehouse_id'] ?? null,
                        'product_name' => $productName,
                        'warehouse_name' => $warehouseName,
                        'current_quantity' => $currentQty,
                        'reorder_point' => $reorderPoint,
                        'safety_stock' => $item['safety_stock'] ?? 0,
                        'gap' => $gap,
                    ])
                    ->reference($item['product_id'] ?? null)
                    ->makeDecision();

                $decisions->addDecision($decision);
            }

            $outOfStockItems = $inventoryStats['out_of_stock_items'] ?? [];
            foreach ($outOfStockItems as $item) {
                $productName = $item['product_name'] ?? '未知商品';
                $warehouseName = $item['warehouse_name'] ?? '未知仓库';

                $decision = $engine
                    ->decision('out_of_stock_alert')
                    ->critical()
                    ->confidence(98)
                    ->criticalRisk()
                    ->reason("{$productName} ({$warehouseName}) 已断货！")
                    ->recommendedAction('紧急采购或调仓')
                    ->meta([
                        'product_id' => $item['product_id'] ?? null,
                        'warehouse_id' => $item['warehouse_id'] ?? null,
                    ])
                    ->makeDecision();

                $decisions->addDecision($decision);
            }
        }

        $message = $lowStockCount > 0
            ? "已发现 {$lowStockCount} 个低库存商品，生成 {$decisions->count()} 个决策。"
            : '库存正常，当前无需自动补货。';

        return [
            'department' => 'Inventory AI',
            'low_stock_count' => $lowStockCount,
            'status' => $lowStockCount > 0 ? 'warning' : 'healthy',
            'message' => $message,
            'decisions' => $decisions->toArray(),
            'decision_result' => $decisions,
        ];
    }

    public function actions(): array
    {
        return [
            'auto_replenishment',
            'warehouse_transfer',
            'dead_stock_detection',
        ];
    }

    public function report(): array
    {
        return [
            'summary' => 'AI 已完成库存扫描',
            'generated_at' => now(),
        ];
    }

    public function executeActions(array $analysis = []): array
    {
        $actions = [];

        if (isset($analysis['decision_result']) && $analysis['decision_result'] instanceof DecisionResult) {
            $autoExecutable = $analysis['decision_result']->getAutoExecutableDecisions();
            foreach ($autoExecutable as $decision) {
                $actions[] = $decision->getDecisionType();
            }
        }

        return $actions;
    }

    protected function calculateConfidence(int $currentQty, int $reorderPoint, int $gap): int
    {
        if ($currentQty <= 0) {
            return 98;
        }

        if ($currentQty < $reorderPoint * 0.5) {
            return 92;
        }

        if ($gap > 100) {
            return 88;
        }

        if ($gap > 50) {
            return 82;
        }

        return 75;
    }
}
