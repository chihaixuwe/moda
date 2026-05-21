<?php

namespace App\AI\RealityIO;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ExecutionGateway
{
    protected string $gatewayId;
    protected ERPConnector $erp;
    protected FinanceConnector $finance;
    protected SupplyChainConnector $supplyChain;
    protected MarketDataConnector $market;
    protected array $config;
    protected array $executionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(
        ERPConnector $erp = null,
        FinanceConnector $finance = null,
        SupplyChainConnector $supplyChain = null,
        MarketDataConnector $market = null,
        array $config = []
    ) {
        $this->gatewayId = uniqid('execution_gateway_', true);
        $this->erp = $erp ?? ERPConnector::make();
        $this->finance = $finance ?? FinanceConnector::make();
        $this->supplyChain = $supplyChain ?? SupplyChainConnector::make();
        $this->market = $market ?? MarketDataConnector::make();
        $this->config = array_merge([
            'mock_mode' => true,
            'enable_real_world' => false,
        ], $config);
        $this->executionHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        ERPConnector $erp = null,
        FinanceConnector $finance = null,
        SupplyChainConnector $supplyChain = null,
        MarketDataConnector $market = null,
        array $config = []
    ): self {
        return new self($erp, $finance, $supplyChain, $market, $config);
    }

    public function getGatewayId(): string
    {
        return $this->gatewayId;
    }

    public function execute(array $intent): array
    {
        Log::info("[ExecutionGateway] Starting execution", [
            'gateway_id' => $this->gatewayId,
            'intent_type' => $intent['type'] ?? 'unknown',
        ]);

        $execution = [
            'execution_id' => uniqid('exec_', true),
            'intent' => $intent,
            'started_at' => Carbon::now()->toDateTimeString(),
            'mode' => $this->config['mock_mode'] ? 'mock' : 'real',
        ];

        try {
            $result = match ($intent['type'] ?? 'unknown') {
                'erp' => $this->erp->execute($intent),
                'finance' => $this->finance->execute($intent),
                'supply_chain' => $this->supplyChain->execute($intent),
                'market' => $this->market->execute($intent),
                default => throw new \Exception("Unknown reality target: " . ($intent['type'] ?? 'unknown')),
            };

            $execution['result'] = $result;
            $execution['status'] = 'completed';
            $execution['completed_at'] = Carbon::now()->toDateTimeString();
            $execution['success'] = true;

        } catch (\Exception $e) {
            Log::error("[ExecutionGateway] Execution failed", [
                'error' => $e->getMessage(),
            ]);

            $execution['status'] = 'failed';
            $execution['error'] = $e->getMessage();
            $execution['completed_at'] = Carbon::now()->toDateTimeString();
            $execution['success'] = false;
        }

        $this->executionHistory[] = $execution;
        $this->updatedAt = Carbon::now();

        Log::info("[ExecutionGateway] Execution complete", [
            'execution_id' => $execution['execution_id'],
            'success' => $execution['success'] ?? false,
        ]);

        return $execution;
    }

    public function fetchReality(): array
    {
        Log::info("[ExecutionGateway] Fetching reality", [
            'gateway_id' => $this->gatewayId,
        ]);

        return [
            'erp' => $this->erp->fetch(),
            'finance' => $this->finance->fetch(),
            'supply_chain' => $this->supplyChain->fetch(),
            'market' => $this->market->fetch(),
            'fetched_at' => Carbon::now()->toDateTimeString(),
        ];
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
            'gateway_id' => $this->gatewayId,
            'config' => $this->config,
            'execution_history_count' => count($this->executionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Execution Gateway】\n";
        $text .= "Gateway ID: {$this->gatewayId}\n";
        $text .= "Mode: " . ($this->config['mock_mode'] ? 'Mock' : 'Real') . "\n";
        $text .= "Real World Enabled: " . ($this->config['enable_real_world'] ? 'Yes' : 'No') . "\n";
        $text .= "Execution History: " . count($this->executionHistory) . "\n";

        return $text;
    }
}
