<?php

namespace App\AI\BusinessOS\Execution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ActionExecutor
{
    protected string $executorId;
    protected array $config;
    protected array $executionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->executorId = uniqid('action_executor_', true);
        $this->config = array_merge([
            'dry_run' => true,
            'require_approval' => true,
        ], $config);
        $this->executionHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getExecutorId(): string
    {
        return $this->executorId;
    }

    public function execute(array $decision, array $validation = []): array
    {
        Log::info("[ActionExecutor] Executing decision", [
            'executor_id' => $this->executorId,
            'decision_id' => $decision['decision_id'] ?? 'unknown',
            'dry_run' => $this->config['dry_run'],
        ]);

        $execution = [
            'execution_id' => uniqid('execution_', true),
            'decision_id' => $decision['decision_id'] ?? 'unknown',
            'started_at' => Carbon::now()->toDateTimeString(),
            'dry_run' => $this->config['dry_run'],
            'action' => $decision['action'] ?? 'unknown',
        ];

        try {
            if (!$this->config['dry_run'] && !($validation['approved'] ?? true)) {
                throw new \Exception("Decision not approved by RiskEvaluator");
            }

            $action = $decision['action'] ?? 'unknown';
            $parameters = $decision['parameters'] ?? [];

            switch ($action) {
                case \App\AI\BusinessOS\Intelligence\BusinessDecisionEngine::ACTION_BUY_INVENTORY:
                    $execution['result'] = $this->executeBuyInventory($parameters);
                    break;
                case \App\AI\BusinessOS\Intelligence\BusinessDecisionEngine::ACTION_SCALE_SUPPLY:
                    $execution['result'] = $this->executeScaleSupply($parameters);
                    break;
                case \App\AI\BusinessOS\Intelligence\BusinessDecisionEngine::ACTION_REDUCE_COST:
                    $execution['result'] = $this->executeReduceCost($parameters);
                    break;
                case \App\AI\BusinessOS\Intelligence\BusinessDecisionEngine::ACTION_PROMOTE:
                    $execution['result'] = $this->executePromote($parameters);
                    break;
                case \App\AI\BusinessOS\Intelligence\BusinessDecisionEngine::ACTION_HOLD:
                    $execution['result'] = $this->executeHold();
                    break;
                default:
                    throw new \Exception("Unknown action: {$action}");
            }

            $execution['status'] = 'completed';
            $execution['success'] = true;
            $execution['completed_at'] = Carbon::now()->toDateTimeString();

        } catch (\Exception $e) {
            Log::error("[ActionExecutor] Execution failed", [
                'error' => $e->getMessage(),
                'exception' => $e->getTraceAsString(),
            ]);

            $execution['status'] = 'failed';
            $execution['error'] = $e->getMessage();
            $execution['success'] = false;
            $execution['completed_at'] = Carbon::now()->toDateTimeString();
        }

        $this->executionHistory[] = $execution;
        $this->updatedAt = Carbon::now();

        Log::info("[ActionExecutor] Execution complete", [
            'status' => $execution['status'],
            'success' => $execution['success'],
        ]);

        return $execution;
    }

    protected function executeBuyInventory(array $parameters): array
    {
        $amount = $parameters['amount'] ?? 100;
        return [
            'action' => 'buy_inventory',
            'amount' => $amount,
            'estimated_cost' => $amount * 50,
            'message' => $this->config['dry_run'] ? 'Dry run: Inventory purchase simulated' : 'Inventory purchase executed',
        ];
    }

    protected function executeScaleSupply(array $parameters): array
    {
        $scaleFactor = $parameters['scale_factor'] ?? 1.2;
        return [
            'action' => 'scale_supply',
            'scale_factor' => $scaleFactor,
            'message' => $this->config['dry_run'] ? 'Dry run: Supply scaling simulated' : 'Supply scaling executed',
        ];
    }

    protected function executeReduceCost(array $parameters): array
    {
        $target = $parameters['cost_reduction_target'] ?? 0.1;
        return [
            'action' => 'reduce_cost',
            'target_reduction' => $target,
            'message' => $this->config['dry_run'] ? 'Dry run: Cost reduction simulated' : 'Cost reduction executed',
        ];
    }

    protected function executePromote(array $parameters): array
    {
        $discount = $parameters['discount_rate'] ?? 0.1;
        return [
            'action' => 'promote',
            'discount_rate' => $discount,
            'message' => $this->config['dry_run'] ? 'Dry run: Promotion simulated' : 'Promotion executed',
        ];
    }

    protected function executeHold(): array
    {
        return [
            'action' => 'hold',
            'message' => 'No action taken - holding position',
        ];
    }

    public function getExecutionHistory(): array
    {
        return $this->executionHistory;
    }

    public function toArray(): array
    {
        return [
            'executor_id' => $this->executorId,
            'config' => $this->config,
            'execution_history_count' => count($this->executionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        return "【Action Executor】\n" .
               "Executor ID: {$this->executorId}\n" .
               "Dry Run: " . ($this->config['dry_run'] ? 'Yes' : 'No') . "\n" .
               "Execution History: " . count($this->executionHistory) . "\n";
    }
}
