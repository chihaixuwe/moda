<?php

namespace App\AI\MetaCivilization\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FinancialExecutionKernel
{
    protected string $kernelId;
    protected array $config;
    protected array $executionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->kernelId = uniqid('financial_execution_', true);
        $this->config = array_merge([
            'transaction_timeout' => 30,
            'retry_limit' => 3,
            'audit_enabled' => true,
            'compliance_enabled' => true,
        ], $config);
        $this->executionHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getKernelId(): string
    {
        return $this->kernelId;
    }

    public function attachToRealityKernel(RealityExecutionKernel $kernel): self
    {
        $kernel->registerSystemHandler(RealityExecutionKernel::SYSTEM_FINANCIAL, function (array $command) {
            return $this->executeFinancialCommand($command);
        });

        return $this;
    }

    public function executeFinancialCommand(array $command): array
    {
        $action = $command['command'] ?? 'unknown';
        $params = $command['params'] ?? [];

        Log::info('[FinancialExecutionKernel] Executing financial command', [
            'kernel_id' => $this->kernelId,
            'action' => $action,
            'params' => $params,
        ]);

        $result = match ($action) {
            'process_payment' => $this->processPayment($params),
            'settle_invoice' => $this->settleInvoice($params),
            'allocate_treasury' => $this->allocateTreasury($params),
            'reconcile_accounts' => $this->reconcileAccounts($params),
            default => [
                'status' => 'error',
                'error' => 'Unknown financial command',
            ],
        };

        $record = array_merge($result, [
            'command' => $action,
            'params' => $params,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ]);

        $this->executionHistory[] = $record;
        $this->updatedAt = Carbon::now();

        return [
            'success' => $result['status'] === 'ok',
            'result' => $record,
        ];
    }

    protected function processPayment(array $params): array
    {
        return [
            'status' => 'ok',
            'transaction_id' => uniqid('payment_', true),
            'amount' => $params['amount'] ?? 0,
            'currency' => $params['currency'] ?? 'CNY',
            'processed_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function settleInvoice(array $params): array
    {
        return [
            'status' => 'ok',
            'invoice_id' => $params['invoice_id'] ?? uniqid('invoice_', true),
            'settled_amount' => $params['amount'] ?? 0,
            'settled_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function allocateTreasury(array $params): array
    {
        return [
            'status' => 'ok',
            'allocation_id' => uniqid('treasury_allocation_', true),
            'allocation' => $params['allocation'] ?? [],
            'allocated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function reconcileAccounts(array $params): array
    {
        return [
            'status' => 'ok',
            'reconciliation_id' => uniqid('reconcile_', true),
            'reference_date' => $params['date'] ?? Carbon::now()->toDateString(),
            'result' => 'balanced',
        ];
    }

    public function getExecutionHistory(): array
    {
        return $this->executionHistory;
    }

    public function toArray(): array
    {
        return [
            'kernel_id' => $this->kernelId,
            'config' => $this->config,
            'history_count' => count($this->executionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Financial Execution Kernel】\n";
        $text .= "Kernel ID: {$this->kernelId}\n";
        $text .= "Transaction Timeout: {$this->config['transaction_timeout']}s\n";
        $text .= "Retry Limit: {$this->config['retry_limit']}\n";
        $text .= "Audit: " . ($this->config['audit_enabled'] ? '✅ Yes' : '❌ No') . "\n";
        $text .= "Compliance: " . ($this->config['compliance_enabled'] ? '✅ Yes' : '❌ No') . "\n";
        $text .= "History: " . count($this->executionHistory) . " records\n";
        $text .= "🌐 Purpose: 现实级金融执行核心 - 管理支付、结算、资金调度与账务对账\n";

        return $text;
    }
}
