<?php

namespace App\AI\God;

use App\AI\God\GodKernel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ExecutionAuthorityLayer
{
    protected string $layerId;
    protected array $config;
    protected array $executionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->layerId = uniqid('execution_authority_', true);
        $this->config = array_merge([
            'current_level' => GodKernel::AUTHORITY_LEVEL_RECOMMEND,
            'max_risk_tolerance' => 0.5,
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

    public function getLayerId(): string
    {
        return $this->layerId;
    }

    public function execute(array $decision): array
    {
        Log::info("[ExecutionAuthorityLayer] Starting authority check", [
            'layer_id' => $this->layerId,
            'current_level' => $this->config['current_level'],
        ]);

        $execution = [
            'execution_id' => uniqid('auth_exec_', true),
            'decision' => $decision,
            'started_at' => Carbon::now()->toDateTimeString(),
            'authority_level' => $this->config['current_level'],
        ];

        try {
            if (!$this->checkRisk($decision)) {
                throw new \Exception("Blocked by God Safety Layer - Risk too high");
            }

            if (!$this->checkAuthority($decision)) {
                throw new \Exception("Blocked by Authority Layer - Insufficient permissions");
            }

            $execution['phase_1_risk_check'] = ['passed' => true];
            $execution['phase_2_authority_check'] = ['passed' => true];
            $execution['phase_3_commit'] = $this->commit($decision);

            $execution['status'] = 'executed';
            $execution['success'] = true;
            $execution['completed_at'] = Carbon::now()->toDateTimeString();

        } catch (\Exception $e) {
            Log::error("[ExecutionAuthorityLayer] Execution blocked", [
                'error' => $e->getMessage(),
            ]);

            $execution['status'] = 'blocked';
            $execution['error'] = $e->getMessage();
            $execution['success'] = false;
            $execution['completed_at'] = Carbon::now()->toDateTimeString();
        }

        $this->executionHistory[] = $execution;
        $this->updatedAt = Carbon::now();

        Log::info("[ExecutionAuthorityLayer] Authority check complete", [
            'execution_id' => $execution['execution_id'],
            'success' => $execution['success'] ?? false,
        ]);

        return $execution;
    }

    protected function checkRisk(array $decision): bool
    {
        $riskScore = $decision['risk_score'] ?? 0.5;
        return $riskScore <= $this->config['max_risk_tolerance'];
    }

    protected function checkAuthority(array $decision): bool
    {
        $requiredLevel = $this->getRequiredAuthorityLevel($decision);
        return $this->config['current_level'] >= $requiredLevel;
    }

    protected function getRequiredAuthorityLevel(array $decision): int
    {
        $riskScore = $decision['risk_score'] ?? 0.5;
        $mode = $decision['mode'] ?? 'stable';

        if ($riskScore > 0.7) {
            return GodKernel::AUTHORITY_LEVEL_GLOBAL;
        }

        if ($mode === 'aggressive_growth' || $mode === 'global_expansion') {
            return GodKernel::AUTHORITY_LEVEL_AUTO;
        }

        if ($mode === 'risk_reduction') {
            return GodKernel::AUTHORITY_LEVEL_SEMI_AUTO;
        }

        return GodKernel::AUTHORITY_LEVEL_RECOMMEND;
    }

    protected function commit(array $decision): array
    {
        return [
            'commit_id' => uniqid('commit_', true),
            'decision_path' => $decision['path_name'] ?? 'unknown',
            'actions' => $decision['recommended_actions'] ?? [],
            'committed_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function getAuthorityLevelName(int $level): string
    {
        return match ($level) {
            GodKernel::AUTHORITY_LEVEL_READ => 'L0 - Read Only',
            GodKernel::AUTHORITY_LEVEL_RECOMMEND => 'L1 - Recommend',
            GodKernel::AUTHORITY_LEVEL_SEMI_AUTO => 'L2 - Semi-Auto',
            GodKernel::AUTHORITY_LEVEL_AUTO => 'L3 - Auto Execute',
            GodKernel::AUTHORITY_LEVEL_GLOBAL => 'L4 - Global Execute',
            GodKernel::AUTHORITY_LEVEL_SYSTEM => 'L5 - System Rewrite',
            default => 'Unknown',
        };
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
            'layer_id' => $this->layerId,
            'config' => $this->config,
            'current_level_name' => $this->getAuthorityLevelName($this->config['current_level']),
            'execution_history_count' => count($this->executionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Execution Authority Layer】\n";
        $text .= "Layer ID: {$this->layerId}\n";
        $text .= "Current Level: " . $this->getAuthorityLevelName($this->config['current_level']) . "\n";
        $text .= "Max Risk Tolerance: " . ($this->config['max_risk_tolerance'] * 100) . "%\n";
        $text .= "Execution History: " . count($this->executionHistory) . "\n";

        return $text;
    }
}
