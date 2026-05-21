<?php

namespace App\AI\Reality\Core;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RealityKernel
{
    protected string $kernelId;
    protected SafetyGovernor $safetyGovernor;
    protected ExecutionRouter $executionRouter;
    protected ActionCommitter $actionCommitter;
    protected array $config;
    protected array $executionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(
        SafetyGovernor $safetyGovernor = null,
        ExecutionRouter $executionRouter = null,
        ActionCommitter $actionCommitter = null,
        array $config = []
    ) {
        $this->kernelId = uniqid('reality_kernel_', true);
        $this->safetyGovernor = $safetyGovernor ?? SafetyGovernor::make();
        $this->executionRouter = $executionRouter ?? ExecutionRouter::make();
        $this->actionCommitter = $actionCommitter ?? ActionCommitter::make();
        $this->config = array_merge([
            'enable_safety' => true,
            'dry_run' => false,
        ], $config);
        $this->executionHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        SafetyGovernor $safetyGovernor = null,
        ExecutionRouter $executionRouter = null,
        ActionCommitter $actionCommitter = null,
        array $config = []
    ): self {
        return new self($safetyGovernor, $executionRouter, $actionCommitter, $config);
    }

    public function getKernelId(): string
    {
        return $this->kernelId;
    }

    public function run(array $intent): array
    {
        Log::info("[RealityKernel] Starting reality execution", [
            'kernel_id' => $this->kernelId,
            'intent_type' => $intent['type'] ?? 'unknown',
        ]);

        $execution = [
            'execution_id' => uniqid('rk_exec_', true),
            'intent' => $intent,
            'started_at' => Carbon::now()->toDateTimeString(),
            'dry_run' => $this->config['dry_run'],
        ];

        try {
            if ($this->config['enable_safety']) {
                $execution['phase_1_safety'] = $this->safetyGovernor->validate($intent);

                if (!$execution['phase_1_safety']['approved']) {
                    throw new \Exception("Safety check failed: " . ($execution['phase_1_safety']['reason'] ?? 'Unknown'));
                }
            }

            $execution['phase_2_routing'] = $this->executionRouter->route($intent);

            if (!$this->config['dry_run']) {
                $execution['phase_3_commit'] = $this->actionCommitter->commit($intent, $execution['phase_2_routing']);
            }

            $execution['status'] = 'completed';
            $execution['success'] = true;
            $execution['completed_at'] = Carbon::now()->toDateTimeString();

        } catch (\Exception $e) {
            Log::error("[RealityKernel] Reality execution failed", [
                'error' => $e->getMessage(),
            ]);

            $execution['status'] = 'failed';
            $execution['error'] = $e->getMessage();
            $execution['success'] = false;
            $execution['completed_at'] = Carbon::now()->toDateTimeString();
        }

        $this->executionHistory[] = $execution;
        $this->updatedAt = Carbon::now();

        Log::info("[RealityKernel] Reality execution complete", [
            'execution_id' => $execution['execution_id'],
            'success' => $execution['success'] ?? false,
        ]);

        return $execution;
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
            'kernel_id' => $this->kernelId,
            'config' => $this->config,
            'execution_history_count' => count($this->executionHistory),
            'safety_governor' => $this->safetyGovernor->toArray(),
            'execution_router' => $this->executionRouter->toArray(),
            'action_committer' => $this->actionCommitter->toArray(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Reality Kernel】\n";
        $text .= "Kernel ID: {$this->kernelId}\n";
        $text .= "Dry Run: " . ($this->config['dry_run'] ? 'Yes' : 'No') . "\n";
        $text .= "Safety Enabled: " . ($this->config['enable_safety'] ? 'Yes' : 'No') . "\n";
        $text .= "Execution History: " . count($this->executionHistory) . "\n";

        $latest = $this->getLatestExecution();
        if ($latest) {
            $text .= "\nLatest Execution:\n";
            $text .= "  Status: {$latest['status']}\n";
            $text .= "  Success: " . ($latest['success'] ? 'Yes' : 'No') . "\n";
        }

        return $text;
    }
}
