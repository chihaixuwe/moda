<?php

namespace App\AI\Reality;

use App\AI\Reality\Universal\UniversalStateTensor;
use App\AI\Reality\Causality\CausalityEngine;
use App\AI\Reality\Constraint\ConstraintEngine;
use App\AI\Reality\Intervention\InterventionPlanner;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RealityCore
{
    protected string $coreId;
    protected UniversalStateTensor $stateTensor;
    protected CausalityEngine $causalityEngine;
    protected ConstraintEngine $constraintEngine;
    protected InterventionPlanner $interventionPlanner;
    protected array $config;
    protected array $metadata;
    protected array $tickHistory;
    protected int $tickCount;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(
        UniversalStateTensor $stateTensor = null,
        CausalityEngine $causalityEngine = null,
        ConstraintEngine $constraintEngine = null,
        InterventionPlanner $interventionPlanner = null,
        array $config = []
    ) {
        $this->coreId = uniqid('reality_core_', true);
        $this->stateTensor = $stateTensor ?? UniversalStateTensor::make();
        $this->causalityEngine = $causalityEngine ?? CausalityEngine::make();
        $this->constraintEngine = $constraintEngine ?? ConstraintEngine::make();
        $this->interventionPlanner = $interventionPlanner ?? InterventionPlanner::make();
        $this->config = array_merge([
            'tick_interval' => 1,
            'max_tick_history' => 1000,
            'enable_interventions' => true,
        ], $config);
        $this->metadata = [];
        $this->tickHistory = [];
        $this->tickCount = 0;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        UniversalStateTensor $stateTensor = null,
        CausalityEngine $causalityEngine = null,
        ConstraintEngine $constraintEngine = null,
        InterventionPlanner $interventionPlanner = null,
        array $config = []
    ): self {
        return new self(
            $stateTensor,
            $causalityEngine,
            $constraintEngine,
            $interventionPlanner,
            $config
        );
    }

    public function getCoreId(): string
    {
        return $this->coreId;
    }

    public function getStateTensor(): UniversalStateTensor
    {
        return $this->stateTensor;
    }

    public function getCausalityEngine(): CausalityEngine
    {
        return $this->causalityEngine;
    }

    public function getConstraintEngine(): ConstraintEngine
    {
        return $this->constraintEngine;
    }

    public function getInterventionPlanner(): InterventionPlanner
    {
        return $this->interventionPlanner;
    }

    public function tick(array $realityInput = []): array
    {
        $this->tickCount++;

        Log::info("[RealityCore] Starting reality tick #{$this->tickCount}", [
            'core_id' => $this->coreId,
        ]);

        $tickResult = [
            'core_id' => $this->coreId,
            'tick_id' => uniqid('tick_', true),
            'tick_number' => $this->tickCount,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        try {
            $state = $this->stateTensor->build($realityInput);
            $tickResult['reality_state'] = $state;

            $causality = $this->causalityEngine->infer($state);
            $tickResult['causality_graph'] = $causality;

            $constraints = $this->constraintEngine->apply($state, $causality);
            $tickResult['constraints'] = $constraints;

            if ($this->config['enable_interventions']) {
                $plan = $this->interventionPlanner->plan($state, $causality, $constraints);
                $tickResult['intervention_plan'] = $plan;
            }

            $tickResult['success'] = true;
            $tickResult['completed_at'] = Carbon::now()->toDateTimeString();

        } catch (\Exception $e) {
            Log::error("[RealityCore] Reality tick failed", [
                'error' => $e->getMessage(),
                'exception' => $e->getTraceAsString(),
            ]);

            $tickResult['success'] = false;
            $tickResult['error'] = $e->getMessage();
            $tickResult['completed_at'] = Carbon::now()->toDateTimeString();
        }

        $this->tickHistory[] = $tickResult;

        if (count($this->tickHistory) > $this->config['max_tick_history']) {
            array_shift($this->tickHistory);
        }

        $this->metadata['last_tick'] = $tickResult;
        $this->updatedAt = Carbon::now();

        Log::info("[RealityCore] Reality tick #{$this->tickCount} complete", [
            'success' => $tickResult['success'] ?? false,
        ]);

        return $tickResult;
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
            'core_id' => $this->coreId,
            'tick_count' => $this->tickCount,
            'state_tensor' => $this->stateTensor->toArray(),
            'causality_engine' => $this->causalityEngine->toArray(),
            'constraint_engine' => $this->constraintEngine->toArray(),
            'intervention_planner' => $this->interventionPlanner->toArray(),
            'config' => $this->config,
            'metadata' => $this->metadata,
            'tick_history_count' => count($this->tickHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "========================================\n";
        $text .= "  🌌 Reality Core\n";
        $text .= "========================================\n\n";
        $text .= "Core ID: {$this->coreId}\n";
        $text .= "Tick Count: {$this->tickCount}\n\n";
        $text .= "--- Universal State Tensor ---\n";
        $text .= $this->stateTensor->toText() . "\n";
        $text .= "\n--- Causality Engine ---\n";
        $text .= $this->causalityEngine->toText() . "\n";
        $text .= "\n--- Constraint Engine ---\n";
        $text .= $this->constraintEngine->toText() . "\n";
        $text .= "\n--- Intervention Planner ---\n";
        $text .= $this->interventionPlanner->toText() . "\n";
        $text .= "\n========================================\n";
        $text .= "  AI = 建模现实本身的可计算结构\n";
        $text .= "========================================\n";

        return $text;
    }
}
