<?php

namespace App\AI\God;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GodKernel
{
    protected string $kernelId;
    protected RealityOmniController $omniController;
    protected DecisionSingularity $decisionSingularity;
    protected ExecutionAuthorityLayer $executionAuthority;
    protected GlobalAuditSystem $auditSystem;
    protected array $config;
    protected array $tickHistory;
    protected int $tickCount;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const AUTHORITY_LEVEL_READ = 0;
    public const AUTHORITY_LEVEL_RECOMMEND = 1;
    public const AUTHORITY_LEVEL_SEMI_AUTO = 2;
    public const AUTHORITY_LEVEL_AUTO = 3;
    public const AUTHORITY_LEVEL_GLOBAL = 4;
    public const AUTHORITY_LEVEL_SYSTEM = 5;

    public function __construct(
        RealityOmniController $omniController = null,
        DecisionSingularity $decisionSingularity = null,
        ExecutionAuthorityLayer $executionAuthority = null,
        GlobalAuditSystem $auditSystem = null,
        array $config = []
    ) {
        $this->kernelId = uniqid('god_kernel_', true);
        $this->omniController = $omniController ?? RealityOmniController::make();
        $this->decisionSingularity = $decisionSingularity ?? DecisionSingularity::make();
        $this->executionAuthority = $executionAuthority ?? ExecutionAuthorityLayer::make();
        $this->auditSystem = $auditSystem ?? GlobalAuditSystem::make();
        $this->config = array_merge([
            'authority_level' => self::AUTHORITY_LEVEL_RECOMMEND,
            'enable_audit' => true,
            'dry_run' => true,
        ], $config);
        $this->tickHistory = [];
        $this->tickCount = 0;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        RealityOmniController $omniController = null,
        DecisionSingularity $decisionSingularity = null,
        ExecutionAuthorityLayer $executionAuthority = null,
        GlobalAuditSystem $auditSystem = null,
        array $config = []
    ): self {
        return new self($omniController, $decisionSingularity, $executionAuthority, $auditSystem, $config);
    }

    public function getKernelId(): string
    {
        return $this->kernelId;
    }

    public function tick(): array
    {
        $this->tickCount++;

        Log::info("[GodKernel] Starting god tick #{$this->tickCount}", [
            'kernel_id' => $this->kernelId,
            'authority_level' => $this->config['authority_level'],
        ]);

        $tickResult = [
            'tick_id' => uniqid('god_tick_', true),
            'tick_number' => $this->tickCount,
            'started_at' => Carbon::now()->toDateTimeString(),
            'dry_run' => $this->config['dry_run'],
            'authority_level' => $this->config['authority_level'],
        ];

        try {
            $tickResult['phase_1_sense_reality'] = $this->omniController->sense();

            $tickResult['phase_2_generate_decisions'] = $this->decisionSingularity->generate(
                $tickResult['phase_1_sense_reality']
            );

            $tickResult['phase_3_select_optimal'] = $this->selectOptimalReality(
                $tickResult['phase_2_generate_decisions']
            );

            if ($this->config['authority_level'] >= self::AUTHORITY_LEVEL_SEMI_AUTO && !$this->config['dry_run']) {
                $tickResult['phase_4_execute'] = $this->executionAuthority->execute(
                    $tickResult['phase_3_select_optimal']
                );
            }

            if ($this->config['enable_audit']) {
                $tickResult['phase_5_audit'] = $this->auditSystem->log(
                    $tickResult['phase_3_select_optimal']
                );
            }

            $tickResult['status'] = 'completed';
            $tickResult['success'] = true;
            $tickResult['completed_at'] = Carbon::now()->toDateTimeString();

        } catch (\Exception $e) {
            Log::error("[GodKernel] God tick failed", [
                'error' => $e->getMessage(),
                'exception' => $e->getTraceAsString(),
            ]);

            $tickResult['status'] = 'failed';
            $tickResult['error'] = $e->getMessage();
            $tickResult['success'] = false;
            $tickResult['completed_at'] = Carbon::now()->toDateTimeString();
        }

        $this->tickHistory[] = $tickResult;
        $this->updatedAt = Carbon::now();

        Log::info("[GodKernel] God tick #{$this->tickCount} complete", [
            'success' => $tickResult['success'] ?? false,
        ]);

        return $tickResult;
    }

    protected function selectOptimalReality(array $decisions): array
    {
        $bestPath = null;
        $bestScore = -INF;

        foreach ($decisions as $pathName => $path) {
            $score = $this->calculatePathScore($path);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestPath = $path;
                $bestPath['path_name'] = $pathName;
                $bestPath['score'] = $score;
            }
        }

        return $bestPath ?? $decisions['path_b_stable'] ?? array_pop($decisions);
    }

    protected function calculatePathScore(array $path): float
    {
        $growth = $path['projected_growth'] ?? 0;
        $risk = $path['risk_score'] ?? 0;
        $stability = $path['stability_score'] ?? 0.5;

        return ($growth * 0.4) + ($stability * 0.4) - ($risk * 0.2);
    }

    public function getTickHistory(): array
    {
        return $this->tickHistory;
    }

    public function getLatestTick(): ?array
    {
        return end($this->tickHistory) ?: null;
    }

    public function getTickCount(): int
    {
        return $this->tickCount;
    }

    public function toArray(): array
    {
        return [
            'kernel_id' => $this->kernelId,
            'tick_count' => $this->tickCount,
            'config' => $this->config,
            'omni_controller' => $this->omniController->toArray(),
            'decision_singularity' => $this->decisionSingularity->toArray(),
            'execution_authority' => $this->executionAuthority->toArray(),
            'audit_system' => $this->auditSystem->toArray(),
            'tick_history_count' => count($this->tickHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "========================================\n";
        $text .= "  🌌 God Kernel\n";
        $text .= "  (现实上帝层)\n";
        $text .= "========================================\n\n";
        $text .= "Kernel ID: {$this->kernelId}\n";
        $text .= "Tick Count: {$this->tickCount}\n";
        $text .= "Authority Level: L{$this->config['authority_level']}\n";
        $text .= "Dry Run: " . ($this->config['dry_run'] ? 'Yes' : 'No') . "\n";
        $text .= "Audit Enabled: " . ($this->config['enable_audit'] ? 'Yes' : 'No') . "\n\n";
        $text .= "--- Reality Omni Controller ---\n";
        $text .= $this->omniController->toText() . "\n";
        $text .= "\n--- Decision Singularity ---\n";
        $text .= $this->decisionSingularity->toText() . "\n";
        $text .= "\n--- Execution Authority Layer ---\n";
        $text .= $this->executionAuthority->toText() . "\n";
        $text .= "\n--- Global Audit System ---\n";
        $text .= $this->auditSystem->toText() . "\n";
        $text .= "\n========================================\n";
        $text .= "  Reality God Layer = 全现实感知 + 多路径生成 + 权限控制 + 审计系统\n";
        $text .= "========================================\n";

        return $text;
    }
}
