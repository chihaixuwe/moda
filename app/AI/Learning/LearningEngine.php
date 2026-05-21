<?php

namespace App\AI\Learning;

use App\AI\Core\DataEngine\DataEngine;
use App\AI\Learning\ReinforcementLearningBridge;
use App\AI\Memory\MemoryEngine;
use Carbon\Carbon;

class LearningEngine
{
    protected ?int $tenantId;
    protected ?DataEngine $dataEngine;
    protected ?MemoryEngine $memoryEngine;
    protected PatternLearningEngine $patternEngine;
    protected BehaviorLearningEngine $behaviorEngine;
    protected ForecastLearningEngine $forecastEngine;
    protected StrategyLearningEngine $strategyEngine;
    protected LearningFeedbackEngine $feedbackEngine;
    protected ReinforcementLearningBridge $reinforcementBridge;
    protected array $learningRecords;

    public function __construct(
        ?int $tenantId = null,
        ?DataEngine $dataEngine = null,
        ?MemoryEngine $memoryEngine = null
    ) {
        $this->tenantId = $tenantId;
        $this->dataEngine = $dataEngine;
        $this->memoryEngine = $memoryEngine;

        $this->patternEngine = PatternLearningEngine::make($tenantId, $dataEngine, $memoryEngine);
        $this->behaviorEngine = BehaviorLearningEngine::make($tenantId);
        $this->forecastEngine = ForecastLearningEngine::make($tenantId, $dataEngine, $memoryEngine);
        $this->strategyEngine = StrategyLearningEngine::make($tenantId, $dataEngine, $memoryEngine);
        $this->feedbackEngine = LearningFeedbackEngine::make($tenantId);
        $this->reinforcementBridge = ReinforcementLearningBridge::make($tenantId ? "tenant_{$tenantId}" : 'global_autonomy');
        $this->learningRecords = [];
    }

    public static function make(
        ?int $tenantId = null,
        ?DataEngine $dataEngine = null,
        ?MemoryEngine $memoryEngine = null
    ): self {
        return new self($tenantId, $dataEngine, $memoryEngine);
    }

    public function runFullLearningCycle(): array
    {
        return [
            'cycle_date' => Carbon::now()->toDateString(),
            'patterns' => $this->patternEngine->learnPatterns(),
            'behaviors' => $this->behaviorEngine->learnBehaviors(),
            'forecasts' => $this->forecastEngine->generateForecasts(),
            'strategy' => $this->strategyEngine->learnStrategy(),
            'feedback' => $this->feedbackEngine->getLearningSummary(),
            'generated_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function record(array $decision, array $execution): array
    {
        $action = $decision['action_type'] ?? $decision['decision_type'] ?? 'unknown_action';
        $state = $this->buildLearningState($decision, $execution);
        $nextState = $this->buildNextLearningState($execution);
        $reward = $this->calculateExecutionReward($decision, $execution);

        $this->reinforcementBridge->update($state, $action, $reward, $nextState);

        $record = [
            'record_id' => uniqid('learning_record_', true),
            'decision' => $decision,
            'execution' => $execution,
            'state' => $state,
            'next_state' => $nextState,
            'action' => $action,
            'reward' => $reward,
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->learningRecords[] = $record;

        return $record;
    }

    public function learn(): array
    {
        $cycle = $this->runFullLearningCycle();

        return array_merge($cycle, [
            'reinforcement_learning' => $this->reinforcementBridge->getState(),
            'learning_records' => array_slice($this->learningRecords, -20),
        ]);
    }

    protected function buildLearningState(array $decision, array $execution): array
    {
        return [
            'decision_type' => $decision['decision_type'] ?? 'unknown',
            'action_type' => $decision['action_type'] ?? $decision['action'] ?? 'unknown',
            'confidence' => $decision['confidence'] ?? 0,
            'risk' => $decision['risk'] ?? 'medium',
            'execution_status' => $execution['success'] ?? false ? 'success' : 'failure',
            'execution_duration' => $execution['duration_ms'] ?? 0,
        ];
    }

    protected function buildNextLearningState(array $execution): array
    {
        return [
            'success' => $execution['success'] ?? false,
            'duration_ms' => $execution['duration_ms'] ?? 0,
            'result' => $execution['result'] ?? null,
            'completed_at' => $execution['completed_at'] ?? Carbon::now()->toDateTimeString(),
        ];
    }

    protected function calculateExecutionReward(array $decision, array $execution): float
    {
        $reward = 0.0;

        if (!empty($execution['success'])) {
            $reward += 0.6;
        }

        if (!empty($decision['confidence'])) {
            $reward += min(0.3, ($decision['confidence'] / 100) * 0.3);
        }

        if (!empty($execution['metrics']['profit_margin'])) {
            $reward += min(0.2, $execution['metrics']['profit_margin'] / 100);
        }

        if (!empty($execution['metrics']['loss']) || !empty($execution['metrics']['risk'])) {
            $reward -= min(0.5, ($execution['metrics']['loss'] ?? 0) / 100);
        }

        return round(max(-1.0, min(1.0, $reward)), 4);
    }

    public function getReinforcementState(): array
    {
        return $this->reinforcementBridge->getState();
    }

    public function getLearningRecords(): array
    {
        return $this->learningRecords;
    }

    public function getQuickInsights(): array
    {
        $patterns = $this->patternEngine->learnPatterns();
        $behaviors = $this->behaviorEngine->learnBehaviors();
        $forecasts = $this->forecastEngine->generateForecasts();
        $strategy = $this->strategyEngine->learnStrategy();

        $insights = [];

        if (!empty($patterns['seasonal_patterns'])) {
            foreach ($patterns['seasonal_patterns'] as $p) {
                if (isset($p['recommendation'])) {
                    $insights[] = "📅 {$p['recommendation']}";
                }
            }
        }

        if (!empty($forecasts['inventory_forecast'])) {
            foreach (array_slice($forecasts['inventory_forecast'], 0, 3) as $f) {
                if (isset($f['recommendation'])) {
                    $insights[] = "📦 {$f['recommendation']}";
                }
            }
        }

        if (!empty($forecasts['trend_forecast'])) {
            foreach ($forecasts['trend_forecast'] as $t) {
                if (isset($t['recommendation'])) {
                    $insights[] = "🔮 {$t['recommendation']}";
                }
            }
        }

        return $insights;
    }

    public function pattern(): PatternLearningEngine
    {
        return $this->patternEngine;
    }

    public function behavior(): BehaviorLearningEngine
    {
        return $this->behaviorEngine;
    }

    public function forecast(): ForecastLearningEngine
    {
        return $this->forecastEngine;
    }

    public function strategy(): StrategyLearningEngine
    {
        return $this->strategyEngine;
    }

    public function feedback(): LearningFeedbackEngine
    {
        return $this->feedbackEngine;
    }

    public function toText(): string
    {
        $cycle = $this->runFullLearningCycle();

        $text = "【AI 企业经营学习系统】\n\n";
        $text .= "学习日期：{$cycle['cycle_date']}\n\n";

        $text .= $this->patternEngine->toText();
        $text .= "\n---\n\n";

        $text .= $this->behaviorEngine->toText();
        $text .= "\n---\n\n";

        $text .= $this->forecastEngine->toText();
        $text .= "\n---\n\n";

        $text .= $this->strategyEngine->toText();
        $text .= "\n---\n\n";

        $text .= $this->feedbackEngine->toText();

        return $text;
    }

    public function getCEOView(): array
    {
        $cycle = $this->runFullLearningCycle();

        return [
            'learning_date' => $cycle['cycle_date'],
            'key_insights' => $this->getQuickInsights(),
            'top_patterns' => array_slice($cycle['patterns']['seasonal_patterns'] ?? [], 0, 3),
            'top_forecasts' => array_slice($cycle['forecasts']['inventory_forecast'] ?? [], 0, 3),
            'current_strategy' => $cycle['strategy']['current_strategy'] ?? null,
            'owner_profile' => $this->behaviorEngine->getOwnerProfile(),
        ];
    }
}
