<?php

namespace App\AI\Agents\Departments;

use App\AI\Agents\Core\BaseAgent;
use App\AI\Agents\Core\AgentTask;
use App\AI\Agents\Core\AgentResponse;
use App\AI\Agents\Core\AgentMessage;
use App\AI\EventBus\Events\SupplierRiskEvent;

class PurchaseAgent extends BaseAgent
{
    protected string $name = 'purchase-agent';
    protected string $description = '负责采购计划、供应商协作、自动采购建议的 Agent';
    protected array $capabilities = [
        'create_purchase_plan',
        'find_supplier',
        'compare_prices',
        'generate_purchase_order',
        'request_finance_approval',
    ];

    public function __construct(
        ?int $tenantId = null,
        ?\App\AI\Core\DataEngine\DataEngine $dataEngine = null,
        ?\App\AI\Memory\MemoryEngine $memoryEngine = null,
        ?\App\AI\Agents\Core\AgentRegistry $agentRegistry = null
    ) {
        parent::__construct($tenantId, $dataEngine, $memoryEngine, $agentRegistry);

        $this->subscribeToEvents([
            'supplier.risk',
            'stock.low',
        ]);

        $this->onMessageReceived(function (AgentMessage $message) {
            $this->handleAgentMessage($message);
        });
    }

    protected function doExecuteTask(AgentTask $task): array
    {
        $taskType = $task->getTaskType();

        switch ($taskType) {
            case 'create_purchase_plan':
                return $this->createPurchasePlan($task);
            case 'find_supplier':
                return $this->findSupplier($task);
            case 'compare_prices':
                return $this->comparePrices($task);
            case 'generate_purchase_order':
                return $this->generatePurchaseOrder($task);
            case 'request_finance_approval':
                return $this->requestFinanceApproval($task);
            default:
                throw new \Exception("Unknown task type: {$taskType}");
        }
    }

    protected function createPurchasePlan(AgentTask $task): array
    {
        $productId = $task->get('product_id');
        $productName = $task->get('product_name', 'Unknown Product');
        $quantityNeeded = $task->get('quantity_needed', 50);
        $warehouseId = $task->get('warehouse_id');
        $requestedBy = $task->get('requested_by', 'unknown');

        $plan = [
            'product_id' => $productId,
            'product_name' => $productName,
            'quantity_needed' => $quantityNeeded,
            'warehouse_id' => $warehouseId,
            'requested_by' => $requestedBy,
            'plan_id' => uniqid('plan_', true),
            'status' => 'draft',
            'created_at' => now()->toDateTimeString(),
        ];

        $this->sendMessage(
            'finance-agent',
            'check_cashflow',
            [
                'plan_id' => $plan['plan_id'],
                'product_id' => $productId,
                'product_name' => $productName,
                'estimated_cost' => $quantityNeeded * ($task->get('unit_cost', 10)),
                'requested_by' => $this->name,
            ]
        );

        return $plan;
    }

    protected function findSupplier(AgentTask $task): array
    {
        $productId = $task->get('product_id');

        $suppliers = [
            [
                'supplier_id' => 1,
                'supplier_name' => '默认供应商',
                'price' => 10.0,
                'lead_time' => 7,
                'reliability' => 'high',
            ],
        ];

        if ($this->memoryEngine) {
            try {
                $supplierSummary = $this->memoryEngine->supplier()->summarize();
            } catch (\Exception $e) {
                // Ignore
            }
        }

        return [
            'product_id' => $productId,
            'suppliers' => $suppliers,
            'recommended_supplier_id' => 1,
        ];
    }

    protected function comparePrices(AgentTask $task): array
    {
        $productId = $task->get('product_id');
        $suppliers = $task->get('suppliers', []);

        if (empty($suppliers)) {
            $suppliers = $this->findSupplier($task)['suppliers'];
        }

        usort($suppliers, function ($a, $b) {
            return ($a['price'] ?? 999) <=> ($b['price'] ?? 999);
        });

        return [
            'product_id' => $productId,
            'best_price' => $suppliers[0]['price'] ?? null,
            'best_supplier' => $suppliers[0]['supplier_name'] ?? null,
            'all_suppliers' => $suppliers,
        ];
    }

    protected function generatePurchaseOrder(AgentTask $task): array
    {
        $productId = $task->get('product_id');
        $productName = $task->get('product_name', 'Unknown Product');
        $quantity = $task->get('quantity', 50);
        $supplierId = $task->get('supplier_id', 1);
        $unitCost = $task->get('unit_cost', 10);

        $totalCost = $quantity * $unitCost;

        return [
            'purchase_order_id' => uniqid('po_', true),
            'product_id' => $productId,
            'product_name' => $productName,
            'quantity' => $quantity,
            'supplier_id' => $supplierId,
            'unit_cost' => $unitCost,
            'total_cost' => $totalCost,
            'status' => 'draft',
            'created_at' => now()->toDateTimeString(),
        ];
    }

    protected function requestFinanceApproval(AgentTask $task): array
    {
        $planId = $task->get('plan_id');
        $estimatedCost = $task->get('estimated_cost', 0);

        $this->sendMessage(
            'finance-agent',
            'approve_purchase',
            [
                'plan_id' => $planId,
                'estimated_cost' => $estimatedCost,
                'requested_by' => $this->name,
            ]
        );

        return [
            'approval_request_sent' => true,
            'to_agent' => 'finance-agent',
            'plan_id' => $planId,
            'estimated_cost' => $estimatedCost,
        ];
    }

    protected function handleAgentMessage(AgentMessage $message): void
    {
        $taskType = $message->getTaskType();

        if ($taskType === 'create_purchase_plan') {
            $task = AgentTask::make(
                'create_purchase_plan',
                $this->name,
                $message->getPayload()
            );
            $this->executeTask($task);
        }
    }

    protected function onEventReceived($event): void
    {
        if ($event instanceof SupplierRiskEvent) {
            $this->handleSupplierRiskEvent($event);
        } elseif ($event->getName() === 'stock.low') {
            $this->handleStockLowEvent($event);
        }
    }

    protected function handleSupplierRiskEvent(SupplierRiskEvent $event): void
    {
        $task = AgentTask::make(
            'find_supplier',
            $this->name,
            $event->getPayload()
        );
        $this->executeTask($task);
    }

    protected function handleStockLowEvent($event): void
    {
        $task = AgentTask::make(
            'create_purchase_plan',
            $this->name,
            $event->getPayload()
        );
        $this->executeTask($task);
    }
}
