<?php

namespace App\AI\Reality\Sync;

use App\AI\Reality\Connectors\ShopifyConnector;
use App\AI\Reality\Connectors\ERPConnector;
use App\AI\Reality\Connectors\Alibaba1688Connector;
use App\AI\Reality\Safety\HumanOverride;
use App\AI\Reality\Safety\FinancialSafetyCap;
use App\AI\Reality\Safety\ExecutionSandboxMode;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ExecutionSyncLayer
{
    protected string $syncId;
    protected ShopifyConnector $shopify;
    protected ERPConnector $erp;
    protected Alibaba1688Connector $alibaba;
    protected HumanOverride $humanOverride;
    protected FinancialSafetyCap $financialCap;
    protected ExecutionSandboxMode $sandbox;
    protected array $config;
    protected array $executionHistory;
    protected Carbon $updatedAt;

    public function __construct(
        ShopifyConnector $shopify = null,
        ERPConnector $erp = null,
        Alibaba1688Connector $alibaba = null,
        HumanOverride $humanOverride = null,
        FinancialSafetyCap $financialCap = null,
        ExecutionSandboxMode $sandbox = null,
        array $config = []
    ) {
        $this->syncId = uniqid('execution_sync_', true);
        $this->shopify = $shopify ?? ShopifyConnector::make();
        $this->erp = $erp ?? ERPConnector::make();
        $this->alibaba = $alibaba ?? Alibaba1688Connector::make();
        $this->humanOverride = $humanOverride ?? HumanOverride::make();
        $this->financialCap = $financialCap ?? FinancialSafetyCap::make();
        $this->sandbox = $sandbox ?? ExecutionSandboxMode::make();
        $this->config = array_merge([
            'sync_timeout' => 300,
            'max_retries' => 3,
            'enable_atomic_sync' => true,
        ], $config);
        $this->executionHistory = [];
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        ShopifyConnector $shopify = null,
        ERPConnector $erp = null,
        Alibaba1688Connector $alibaba = null,
        HumanOverride $humanOverride = null,
        FinancialSafetyCap $financialCap = null,
        ExecutionSandboxMode $sandbox = null,
        array $config = []
    ): self {
        return new self(
            $shopify,
            $erp,
            $alibaba,
            $humanOverride,
            $financialCap,
            $sandbox,
            $config
        );
    }

    public function getSyncId(): string
    {
        return $this->syncId;
    }

    public function syncOrder(array $order): array
    {
        Log::info("[ExecutionSyncLayer] Starting order sync", [
            'sync_id' => $this->syncId,
            'order_id' => $order['id'] ?? 'unknown',
        ]);

        $execution = [
            'sync_id' => $this->syncId,
            'execution_id' => uniqid('execution_', true),
            'order' => $order,
            'started_at' => Carbon::now()->toDateTimeString(),
            'steps' => [],
            'status' => 'pending',
        ];

        try {
            if (!$this->passesSafetyChecks($order)) {
                $execution['status'] = 'blocked_by_safety';
                $execution['error'] = 'Failed safety checks';
                $this->recordExecution($execution);
                return $execution;
            }

            $execution['steps'][] = $this->executeSupplierOrder($order);
            $execution['steps'][] = $this->updateERPStock($order);
            $execution['steps'][] = $this->syncShopifyInventory($order);

            $execution['status'] = 'completed';
            $execution['completed_at'] = Carbon::now()->toDateTimeString();

        } catch (\Exception $e) {
            $execution['status'] = 'failed';
            $execution['error'] = $e->getMessage();
            $execution['failed_at'] = Carbon::now()->toDateTimeString();

            Log::error("[ExecutionSyncLayer] Order sync failed", [
                'sync_id' => $this->syncId,
                'error' => $e->getMessage(),
            ]);
        }

        $this->recordExecution($execution);
        return $execution;
    }

    protected function passesSafetyChecks(array $order): bool
    {
        if ($this->humanOverride->requiresApproval($order)) {
            Log::info("[ExecutionSyncLayer] Requires human approval", [
                'sync_id' => $this->syncId,
            ]);
            return false;
        }

        if (!$this->financialCap->canAfford($order)) {
            Log::warning("[ExecutionSyncLayer] Exceeds financial cap", [
                'sync_id' => $this->syncId,
            ]);
            return false;
        }

        if ($this->sandbox->isSandboxed()) {
            Log::info("[ExecutionSyncLayer] Running in sandbox mode", [
                'sync_id' => $this->syncId,
            ]);
        }

        return true;
    }

    protected function executeSupplierOrder(array $order): array
    {
        Log::info("[ExecutionSyncLayer] Executing supplier order", [
            'sync_id' => $this->syncId,
        ]);

        if ($this->sandbox->isSandboxed()) {
            return [
                'step' => 'supplier_order',
                'status' => 'sandboxed',
                'message' => 'Order simulation complete',
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
        }

        return [
            'step' => 'supplier_order',
            'status' => 'completed',
            'connector' => 'alibaba',
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function updateERPStock(array $order): array
    {
        Log::info("[ExecutionSyncLayer] Updating ERP stock", [
            'sync_id' => $this->syncId,
        ]);

        return [
            'step' => 'erp_stock_update',
            'status' => 'completed',
            'connector' => 'erp',
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function syncShopifyInventory(array $order): array
    {
        Log::info("[ExecutionSyncLayer] Syncing Shopify inventory", [
            'sync_id' => $this->syncId,
        ]);

        return [
            'step' => 'shopify_inventory_sync',
            'status' => 'completed',
            'connector' => 'shopify',
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function recordExecution(array $execution): void
    {
        $this->executionHistory[] = $execution;
        $this->updatedAt = Carbon::now();
    }

    public function getExecutionHistory(): array
    {
        return $this->executionHistory;
    }

    public function getLatestExecution(): ?array
    {
        return end($this->executionHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'sync_id' => $this->syncId,
            'config' => $this->config,
            'execution_count' => count($this->executionHistory),
            'latest_execution' => $this->getLatestExecution(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $latestExecution = $this->getLatestExecution();

        $text = "【Execution Sync Layer】\n";
        $text .= "Sync ID: {$this->syncId}\n";
        $text .= "Total Executions: " . count($this->executionHistory) . "\n";

        if ($latestExecution) {
            $text .= "\nLatest Execution:\n";
            $text .= "  ID: {$latestExecution['execution_id']}\n";
            $text .= "  Status: {$latestExecution['status']}\n";
            $text .= "  Steps: " . count($latestExecution['steps'] ?? []) . "\n";
        }

        return $text;
    }
}
