<?php

namespace App\AI\Agents\Departments;

use App\AI\Agents\Core\BaseAgent;
use App\AI\Agents\Core\AgentTask;
use App\AI\Agents\Core\AgentResponse;
use App\AI\Agents\Core\AgentMessage;
use App\AI\EventBus\Events\StockLowEvent;
use App\AI\EventBus\Events\HotProductDetectedEvent;

class InventoryAgent extends BaseAgent
{
    protected string $name = 'inventory-agent';
    protected string $description = '负责库存管理、补货判断、库存预测的 Agent';
    protected array $capabilities = [
        'check_inventory',
        'analyze_stock_risk',
        'forecast_inventory',
        'request_restock',
    ];

    public function __construct(
        ?int $tenantId = null,
        ?\App\AI\Core\DataEngine\DataEngine $dataEngine = null,
        ?\App\AI\Memory\MemoryEngine $memoryEngine = null,
        ?\App\AI\Agents\Core\AgentRegistry $agentRegistry = null
    ) {
        parent::__construct($tenantId, $dataEngine, $memoryEngine, $agentRegistry);

        $this->subscribeToEvents([
            'stock.low',
            'sales.spike',
        ]);
    }

    protected function doExecuteTask(AgentTask $task): array
    {
        $taskType = $task->getTaskType();

        switch ($taskType) {
            case 'check_inventory':
                return $this->checkInventory($task);
            case 'analyze_stock_risk':
                return $this->analyzeStockRisk($task);
            case 'forecast_inventory':
                return $this->forecastInventory($task);
            case 'request_restock':
                return $this->requestRestock($task);
            default:
                throw new \Exception("Unknown task type: {$taskType}");
        }
    }

    protected function checkInventory(AgentTask $task): array
    {
        $productId = $task->get('product_id');
        $warehouseId = $task->get('warehouse_id');

        $stats = [
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'current_quantity' => $task->get('current_quantity', 0),
            'reorder_point' => $task->get('reorder_point', 50),
            'safety_stock' => $task->get('safety_stock', 30),
            'status' => 'healthy',
        ];

        if ($stats['current_quantity'] <= 0) {
            $stats['status'] = 'out_of_stock';
            $stats['needs_restock'] = true;
        } elseif ($stats['current_quantity'] < $stats['reorder_point']) {
            $stats['status'] = 'low_stock';
            $stats['needs_restock'] = true;
        }

        $stats['gap'] = max(0, $stats['reorder_point'] - $stats['current_quantity']);

        return $stats;
    }

    protected function analyzeStockRisk(AgentTask $task): array
    {
        $risks = [
            'low_stock_count' => 0,
            'out_of_stock_count' => 0,
            'overstock_count' => 0,
            'overall_risk' => 'low',
            'risk_items' => [],
        ];

        if ($this->dataEngine) {
            try {
                $inventoryStats = $this->dataEngine->inventory()->getInventoryStats();
                $risks['low_stock_count'] = count($inventoryStats['low_stock_items'] ?? []);
                $risks['out_of_stock_count'] = count($inventoryStats['out_of_stock_items'] ?? []);
                $risks['overstock_count'] = count($inventoryStats['overstock_items'] ?? []);
            } catch (\Exception $e) {
                // Ignore
            }
        }

        if ($risks['out_of_stock_count'] > 0) {
            $risks['overall_risk'] = 'critical';
        } elseif ($risks['low_stock_count'] > 3) {
            $risks['overall_risk'] = 'high';
        } elseif ($risks['low_stock_count'] > 0) {
            $risks['overall_risk'] = 'medium';
        }

        return $risks;
    }

    protected function forecastInventory(AgentTask $task): array
    {
        $productId = $task->get('product_id');
        $days = $task->get('days', 14);
        $dailySales = $task->get('daily_sales', 5);

        $currentQty = $task->get('current_quantity', 0);
        $daysLeft = $dailySales > 0 ? (int)floor($currentQty / $dailySales) : 0;

        return [
            'product_id' => $productId,
            'forecast_days' => $days,
            'daily_sales' => $dailySales,
            'current_quantity' => $currentQty,
            'estimated_days_left' => $daysLeft,
            'estimated_out_of_stock_date' => $daysLeft > 0
                ? now()->addDays($daysLeft)->toDateString()
                : 'today',
            'needs_restock' => $daysLeft <= $days,
        ];
    }

    protected function requestRestock(AgentTask $task): array
    {
        $productId = $task->get('product_id');
        $productName = $task->get('product_name', 'Unknown Product');
        $quantityNeeded = $task->get('quantity_needed', 50);
        $warehouseId = $task->get('warehouse_id');

        $this->sendMessage(
            'purchase-agent',
            'create_purchase_plan',
            [
                'product_id' => $productId,
                'product_name' => $productName,
                'quantity_needed' => $quantityNeeded,
                'warehouse_id' => $warehouseId,
                'requested_by' => $this->name,
                'requested_at' => now()->toDateTimeString(),
            ]
        );

        return [
            'request_sent' => true,
            'to_agent' => 'purchase-agent',
            'product_id' => $productId,
            'quantity_needed' => $quantityNeeded,
        ];
    }

    protected function onEventReceived($event): void
    {
        if ($event instanceof StockLowEvent) {
            $this->handleStockLowEvent($event);
        } elseif ($event->getName() === 'sales.spike') {
            $this->handleSalesSpikeEvent($event);
        }
    }

    protected function handleStockLowEvent(StockLowEvent $event): void
    {
        $task = AgentTask::make(
            'check_inventory',
            $this->name,
            $event->getPayload()
        );

        $this->executeTask($task);
    }

    protected function handleSalesSpikeEvent($event): void
    {
        $task = AgentTask::make(
            'forecast_inventory',
            $this->name,
            array_merge($event->getPayload(), ['days' => 14])
        );

        $this->executeTask($task);
    }
}
