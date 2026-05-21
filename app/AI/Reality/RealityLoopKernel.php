<?php

namespace App\AI\Reality;

use App\AI\RealityIO\ExecutionGateway;
use App\AI\Reality\Universal\UniversalStateTensor;
use App\AI\Time\FutureSimulator;
use App\AI\Evolution\CodeMutationEngine;
use App\AI\Evolution\StrategyRewriter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RealityLoopKernel
{
    protected string $kernelId;
    protected ExecutionGateway $executionGateway;
    protected UniversalStateTensor $stateTensor;
    protected FutureSimulator $futureSimulator;
    protected CodeMutationEngine $mutationEngine;
    protected StrategyRewriter $strategyRewriter;
    protected array $config;
    protected array $tickHistory;
    protected int $tickCount;
    protected array $currentStrategy;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(
        ExecutionGateway $executionGateway = null,
        UniversalStateTensor $stateTensor = null,
        FutureSimulator $futureSimulator = null,
        CodeMutationEngine $mutationEngine = null,
        StrategyRewriter $strategyRewriter = null,
        array $config = []
    ) {
        $this->kernelId = uniqid('reality_loop_', true);
        $this->executionGateway = $executionGateway ?? ExecutionGateway::make();
        $this->stateTensor = $stateTensor ?? UniversalStateTensor::make();
        $this->futureSimulator = $futureSimulator ?? FutureSimulator::make();
        $this->mutationEngine = $mutationEngine ?? CodeMutationEngine::make();
        $this->strategyRewriter = $strategyRewriter ?? StrategyRewriter::make();
        $this->config = array_merge([
            'simulation_years' => 100,
            'enable_evolution' => true,
            'enable_future_simulation' => true,
        ], $config);
        $this->tickHistory = [];
        $this->tickCount = 0;
        $this->currentStrategy = $this->getDefaultStrategy();
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        ExecutionGateway $executionGateway = null,
        UniversalStateTensor $stateTensor = null,
        FutureSimulator $futureSimulator = null,
        CodeMutationEngine $mutationEngine = null,
        StrategyRewriter $strategyRewriter = null,
        array $config = []
    ): self {
        return new self(
            $executionGateway,
            $stateTensor,
            $futureSimulator,
            $mutationEngine,
            $strategyRewriter,
            $config
        );
    }

    public function getKernelId(): string
    {
        return $this->kernelId;
    }

    public function tick(array $externalInput = []): array
    {
        $this->tickCount++;

        Log::info("[RealityLoopKernel] Starting reality loop tick #{$this->tickCount}", [
            'kernel_id' => $this->kernelId,
        ]);

        $tickResult = [
            'kernel_id' => $this->kernelId,
            'tick_id' => uniqid('rlk_tick_', true),
            'tick_number' => $this->tickCount,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        try {
            $tickResult['phase_1_reality_input'] = $this->executionGateway->fetchReality();

            $mergedInput = array_merge($tickResult['phase_1_reality_input'], $externalInput);
            $tickResult['phase_2_world_state'] = $this->stateTensor->build($mergedInput);

            if ($this->config['enable_future_simulation']) {
                $tickResult['phase_3_time_simulation'] = $this->futureSimulator->simulate(
                    $tickResult['phase_2_world_state'],
                    $this->config['simulation_years']
                );
            }

            $tickResult['phase_4_decision'] = $this->makeDecision(
                $tickResult['phase_2_world_state'],
                $tickResult['phase_3_time_simulation'] ?? null
            );

            if (isset($tickResult['phase_4_decision']['intent'])) {
                $tickResult['phase_5_execution'] = $this->executionGateway->execute(
                    $tickResult['phase_4_decision']['intent']
                );
            }

            if ($this->config['enable_evolution']) {
                $tickResult['phase_6_evolution'] = $this->evolve(
                    $tickResult['phase_2_world_state'],
                    $tickResult['phase_4_decision'] ?? null,
                    $tickResult['phase_5_execution'] ?? null
                );
            }

            $tickResult['success'] = true;
            $tickResult['completed_at'] = Carbon::now()->toDateTimeString();

        } catch (\Exception $e) {
            Log::error("[RealityLoopKernel] Reality loop tick failed", [
                'error' => $e->getMessage(),
                'exception' => $e->getTraceAsString(),
            ]);

            $tickResult['success'] = false;
            $tickResult['error'] = $e->getMessage();
            $tickResult['completed_at'] = Carbon::now()->toDateTimeString();
        }

        $this->tickHistory[] = $tickResult;
        $this->updatedAt = Carbon::now();

        Log::info("[RealityLoopKernel] Reality loop tick #{$this->tickCount} complete", [
            'success' => $tickResult['success'] ?? false,
        ]);

        return $tickResult;
    }

    protected function getDefaultStrategy(): array
    {
        return [
            'objective' => 'profit + survival + expansion',
            'weights' => [
                'profit' => 0.5,
                'risk' => 0.3,
                'growth' => 0.2,
            ],
        ];
    }

    protected function makeDecision(array $state, ?array $future): array
    {
        $decision = [
            'decision_id' => uniqid('decision_', true),
            'strategy' => $this->currentStrategy,
            'state_snapshot' => $state,
            'future_snapshot' => $future,
        ];

        $intent = $this->generateIntent($state, $future);

        if ($intent) {
            $decision['intent'] = $intent;
        }

        return $decision;
    }

    protected function generateIntent(array $state, ?array $future): ?array
    {
        $capitalVelocity = $state['capital_layer']['capital_velocity'] ?? 1.0;
        $systemicRisk = $state['risk_layer']['systemic_risk'] ?? 0.1;

        if ($capitalVelocity < 0.7) {
            return [
                'type' => 'finance',
                'action' => 'receive_payment',
                'amount' => 500000,
                'customer' => 'market_stimulus',
                'reason' => 'Capital velocity too low - inject liquidity',
            ];
        }

        if ($systemicRisk > 0.4) {
            return [
                'type' => 'erp',
                'action' => 'sync_inventory',
                'reason' => 'Systemic risk high - verify inventory',
            ];
        }

        return [
            'type' => 'market',
            'action' => 'get_market_trends',
            'reason' => 'Monitor market conditions',
        ];
    }

    protected function evolve(array $state, ?array $decision, ?array $execution): array
    {
        $evolution = [
            'evolution_id' => uniqid('evo_', true),
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        $metrics = [
            'profit_drop' => 0.05,
            'risk_high' => ($state['risk_layer']['systemic_risk'] ?? 0) > 0.3,
            'systemic_risk' => $state['risk_layer']['systemic_risk'] ?? 0,
            'growth_stagnant' => false,
            'gdp_growth' => 0.02,
            'capital_velocity' => $state['capital_layer']['capital_velocity'] ?? 1.0,
        ];

        $evolution['mutation'] = $this->mutationEngine->mutate($metrics);

        $context = [
            'risk_level' => $state['risk_layer']['systemic_risk'] ?? 0.1,
            'growth_rate' => 0.03,
            'market_volatility' => 0.15,
        ];

        $evolution['strategy_rewrite'] = $this->strategyRewriter->rewrite(
            $this->currentStrategy,
            $context
        );

        if ($evolution['strategy_rewrite']['applied']) {
            $this->currentStrategy = $evolution['strategy_rewrite']['new_strategy'];
        }

        $evolution['completed_at'] = Carbon::now()->toDateTimeString();

        return $evolution;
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

    public function getCurrentStrategy(): array
    {
        return $this->currentStrategy;
    }

    public function toArray(): array
    {
        return [
            'kernel_id' => $this->kernelId,
            'tick_count' => $this->tickCount,
            'current_strategy' => $this->currentStrategy,
            'execution_gateway' => $this->executionGateway->toArray(),
            'state_tensor' => $this->stateTensor->toArray(),
            'future_simulator' => $this->futureSimulator->toArray(),
            'mutation_engine' => $this->mutationEngine->toArray(),
            'strategy_rewriter' => $this->strategyRewriter->toArray(),
            'config' => $this->config,
            'tick_history_count' => count($this->tickHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "========================================\n";
        $text .= "  🌌 Reality Loop Kernel\n";
        $text .= "  (终局工程版)\n";
        $text .= "========================================\n\n";
        $text .= "Kernel ID: {$this->kernelId}\n";
        $text .= "Tick Count: {$this->tickCount}\n\n";
        $text .= "--- Current Strategy ---\n";
        $text .= "  Objective: " . ($this->currentStrategy['objective'] ?? 'unknown') . "\n";
        $text .= "  Weights: Profit=" . ($this->currentStrategy['weights']['profit'] ?? 0);
        $text .= " | Risk=" . ($this->currentStrategy['weights']['risk'] ?? 0);
        $text .= " | Growth=" . ($this->currentStrategy['weights']['growth'] ?? 0) . "\n\n";
        $text .= "--- Execution Gateway ---\n";
        $text .= $this->executionGateway->toText() . "\n";
        $text .= "\n--- Universal State Tensor ---\n";
        $text .= $this->stateTensor->toText() . "\n";
        $text .= "\n--- Future Simulator ---\n";
        $text .= $this->futureSimulator->toText() . "\n";
        $text .= "\n--- Code Mutation Engine ---\n";
        $text .= $this->mutationEngine->toText() . "\n";
        $text .= "\n--- Strategy Rewriter ---\n";
        $text .= $this->strategyRewriter->toText() . "\n";
        $text .= "\n========================================\n";
        $text .= "  Reality Loop OS = 观察现实 + 模拟未来 + 执行现实 + 自我进化\n";
        $text .= "========================================\n";

        return $text;
    }
}
