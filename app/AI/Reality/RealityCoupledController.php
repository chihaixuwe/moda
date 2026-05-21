<?php

namespace App\AI\Reality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\AI\Production\ProductionKernel;
use App\AI\Reality\RealityStateEngine;
use App\AI\Reality\EconomicPulseEngine;

class RealityCoupledController
{
    protected string $controllerId;
    protected array $config;
    protected ProductionKernel $productionKernel;
    protected RealityStateEngine $realityState;
    protected EconomicPulseEngine $economicPulse;
    protected array $controlHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const CONTROL_MODE_CONSERVATIVE = 'conservative';
    public const CONTROL_MODE_BALANCED = 'balanced';
    public const CONTROL_MODE_AGGRESSIVE = 'aggressive';

    public function __construct(
        ProductionKernel $productionKernel = null,
        RealityStateEngine $realityState = null,
        EconomicPulseEngine $economicPulse = null,
        array $config = []
    ) {
        $this->controllerId = uniqid('reality_coupled_', true);
        $this->productionKernel = $productionKernel ?? ProductionKernel::make();
        $this->realityState = $realityState ?? RealityStateEngine::make();
        $this->economicPulse = $economicPulse ?? EconomicPulseEngine::make();
        $this->config = array_merge([
            'control_mode' => self::CONTROL_MODE_BALANCED,
            'coupling_strength' => 0.7,
            'feedback_loop_enabled' => true,
            'sync_interval' => 3600,
        ], $config);
        $this->controlHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        ProductionKernel $productionKernel = null,
        RealityStateEngine $realityState = null,
        EconomicPulseEngine $economicPulse = null,
        array $config = []
    ): self {
        return new self($productionKernel, $realityState, $economicPulse, $config);
    }

    public function getControllerId(): string
    {
        return $this->controllerId;
    }

    public function control(): array
    {
        Log::info("[RealityCoupledController] Starting reality-coupled control cycle", [
            'controller_id' => $this->controllerId,
            'control_mode' => $this->config['control_mode'],
        ]);

        $controlResult = [
            'control_id' => uniqid('reality_control_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
            'control_mode' => $this->config['control_mode'],
            'coupling_strength' => $this->config['coupling_strength'],
        ];

        $controlResult['phase_1_reality_sense'] = $this->senseReality();
        $controlResult['phase_2_signal_translation'] = $this->translateSignals($controlResult['phase_1_reality_sense']);
        $controlResult['phase_3_strategy_adjustment'] = $this->adjustStrategy($controlResult['phase_2_signal_translation']);
        $controlResult['phase_4_execution'] = $this->executeControl($controlResult['phase_3_strategy_adjustment']);
        $controlResult['phase_5_feedback'] = $this->processFeedback($controlResult['phase_4_execution']);

        $this->controlHistory[] = $controlResult;
        $this->updatedAt = Carbon::now();

        Log::info("[RealityCoupledController] Reality-coupled control complete", [
            'control_mode' => $this->config['control_mode'],
        ]);

        return $controlResult;
    }

    protected function senseReality(): array
    {
        $state = $this->realityState->capture();
        $pulse = $this->economicPulse->pulse();

        return [
            'reality_state' => $state,
            'economic_pulse' => $pulse,
            'sensed_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function translateSignals(array $sensedData): array
    {
        $realityState = $sensedData['reality_state'];
        $economicPulse = $sensedData['economic_pulse'];

        $signals = [
            'growth_signal' => $economicPulse['global_growth'],
            'risk_signal' => $this->calculateRiskSignal($realityState, $economicPulse),
            'opportunity_signal' => $this->calculateOpportunitySignal($realityState, $economicPulse),
            'market_sentiment' => $economicPulse['market_sentiment'] ?? 0.5,
        ];

        $signals['overall_signal'] = $this->calculateOverallSignal($signals);

        return [
            'signals' => $signals,
            'translated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function calculateRiskSignal(array $realityState, array $economicPulse): float
    {
        $riskComponents = [];
        $riskComponents[] = $economicPulse['inflation_pressure'] ?? 0.5;
        $riskComponents[] = count($realityState['risk_signals']) > 0 ? 0.6 : 0.3;
        $riskComponents[] = 1 - ($economicPulse['overall_health'] ?? 0.5);

        return array_sum($riskComponents) / count($riskComponents);
    }

    protected function calculateOpportunitySignal(array $realityState, array $economicPulse): float
    {
        $opportunityComponents = [];
        $opportunityComponents[] = $economicPulse['global_growth'] ?? 0.5;
        $opportunityComponents[] = $economicPulse['consumer_strength'] ?? 0.5;
        $opportunityComponents[] = $economicPulse['supply_stability'] ?? 0.5;

        return array_sum($opportunityComponents) / count($opportunityComponents);
    }

    protected function calculateOverallSignal(array $signals): float
    {
        $weighted = 0;
        $weighted += $signals['growth_signal'] * 0.3;
        $weighted += (1 - $signals['risk_signal']) * 0.3;
        $weighted += $signals['opportunity_signal'] * 0.3;
        $weighted += $signals['market_sentiment'] * 0.1;

        return max(0.0, min(1.0, $weighted));
    }

    protected function adjustStrategy(array $translatedSignals): array
    {
        $signals = $translatedSignals['signals'];
        $overallSignal = $signals['overall_signal'];

        $adjustments = [];

        if ($this->config['control_mode'] === self::CONTROL_MODE_CONSERVATIVE) {
            $adjustments['risk_tolerance'] = max(0.1, 0.3 * $overallSignal);
            $adjustments['investment_rate'] = 0.3 + 0.2 * $overallSignal;
        } elseif ($this->config['control_mode'] === self::CONTROL_MODE_BALANCED) {
            $adjustments['risk_tolerance'] = 0.2 + 0.3 * $overallSignal;
            $adjustments['investment_rate'] = 0.4 + 0.3 * $overallSignal;
        } else {
            $adjustments['risk_tolerance'] = 0.3 + 0.4 * $overallSignal;
            $adjustments['investment_rate'] = 0.5 + 0.4 * $overallSignal;
        }

        $adjustments['coupling_factor'] = $this->config['coupling_strength'];

        return [
            'adjustments' => $adjustments,
            'adjusted_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function executeControl(array $strategyAdjustments): array
    {
        try {
            $productionResult = $this->productionKernel->runDaily();

            return [
                'execution_id' => $productionResult['run_id'] ?? uniqid('exec_', true),
                'success' => $productionResult['success'] ?? false,
                'production_result' => $productionResult,
                'executed_at' => Carbon::now()->toDateTimeString(),
            ];
        } catch (\Exception $e) {
            Log::error("[RealityCoupledController] Execution failed", [
                'error' => $e->getMessage(),
            ]);

            return [
                'execution_id' => uniqid('exec_failed_', true),
                'success' => false,
                'error' => $e->getMessage(),
                'executed_at' => Carbon::now()->toDateTimeString(),
            ];
        }
    }

    protected function processFeedback(array $executionResult): array
    {
        if (!$this->config['feedback_loop_enabled']) {
            return [
                'feedback_enabled' => false,
                'processed_at' => Carbon::now()->toDateTimeString(),
            ];
        }

        $success = $executionResult['success'] ?? false;
        $learningUpdate = [
            'reinforcement' => $success ? 0.1 : -0.1,
            'feedback_strength' => $this->config['coupling_strength'],
        ];

        if (!$success && $this->config['control_mode'] !== self::CONTROL_MODE_CONSERVATIVE) {
            $this->config['control_mode'] = self::CONTROL_MODE_BALANCED;
        }

        return [
            'feedback_enabled' => true,
            'learning_update' => $learningUpdate,
            'processed_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function setControlMode(string $mode): void
    {
        $this->config['control_mode'] = $mode;
        $this->updatedAt = Carbon::now();
    }

    public function getControlHistory(): array
    {
        return $this->controlHistory;
    }

    public function toArray(): array
    {
        return [
            'controller_id' => $this->controllerId,
            'config' => $this->config,
            'control_history_count' => count($this->controlHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Reality-Coupled Controller】\n";
        $text .= "Controller ID: {$this->controllerId}\n";
        $text .= "Control Mode: {$this->config['control_mode']}\n";
        $text .= "Coupling Strength: " . ($this->config['coupling_strength'] * 100) . "%\n";
        $text .= "Control Cycles: " . count($this->controlHistory) . "\n";

        return $text;
    }
}
