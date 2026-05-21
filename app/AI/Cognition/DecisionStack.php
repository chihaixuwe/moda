<?php

namespace App\AI\Cognition;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DecisionStack
{
    protected string $stackId;

    protected array $decisionLayers;

    protected array $decisionHistory;

    protected array $activeDecisions;

    public const LAYER_STRATEGIC = 'strategic';
    public const LAYER_TACTICAL = 'tactical';
    public const LAYER_OPERATIONAL = 'operational';
    public const LAYER_EXECUTION = 'execution';
    public const LAYER_FEEDBACK = 'feedback';

    public const DECISION_STATUS_PENDING = 'pending';
    public const DECISION_STATUS_IN_PROGRESS = 'in_progress';
    public const DECISION_STATUS_EXECUTED = 'executed';
    public const DECISION_STATUS_COMPLETED = 'completed';
    public const DECISION_STATUS_FAILED = 'failed';
    public const DECISION_STATUS_REJECTED = 'rejected';

    public const OUTCOME_SUCCESS = 'success';
    public const OUTCOME_PARTIAL = 'partial';
    public const OUTCOME_FAILED = 'failed';

    public function __construct()
    {
        $this->stackId = uniqid('decision_stack_', true);
        $this->decisionLayers = $this->initializeDecisionLayers();
        $this->decisionHistory = [];
        $this->activeDecisions = [];

        Log::info('[DecisionStack] Decision Stack initialized', [
            'stack_id' => $this->stackId,
        ]);
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeDecisionLayers(): array
    {
        return [
            self::LAYER_STRATEGIC => [
                'name' => 'Strategic Layer',
                'description' => 'Long-term, high-level strategic decisions',
                'time_horizon' => 'months_to_years',
                'authority_level' => 'ceo',
                'decision_types' => ['market_positioning', 'brand_strategy', 'investment_allocation', 'major_policy_changes'],
            ],
            self::LAYER_TACTICAL => [
                'name' => 'Tactical Layer',
                'description' => 'Medium-term implementation decisions',
                'time_horizon' => 'weeks_to_months',
                'authority_level' => 'director',
                'decision_types' => ['campaign_planning', 'inventory_strategy', 'pricing_adjustments', 'resource_allocation'],
            ],
            self::LAYER_OPERATIONAL => [
                'name' => 'Operational Layer',
                'description' => 'Day-to-day operational decisions',
                'time_horizon' => 'days_to_weeks',
                'authority_level' => 'manager',
                'decision_types' => ['order_placement', 'staff_scheduling', 'task_prioritization', 'issue_resolution'],
            ],
            self::LAYER_EXECUTION => [
                'name' => 'Execution Layer',
                'description' => 'Immediate action execution',
                'time_horizon' => 'minutes_to_hours',
                'authority_level' => 'agent',
                'decision_types' => ['action_execution', 'api_calls', 'notifications', 'immediate_responses'],
            ],
            self::LAYER_FEEDBACK => [
                'name' => 'Feedback Layer',
                'description' => 'Outcome analysis and learning',
                'time_horizon' => 'continuous',
                'authority_level' => 'self_reflective',
                'decision_types' => ['outcome_analysis', 'adjustments', 'learning', 'optimization'],
            ],
        ];
    }

    public function makeDecision(
        string $layer,
        string $decisionType,
        string $description,
        array $options,
        array $context = []
    ): array {
        $decisionId = uniqid('decision_', true);

        Log::info('[DecisionStack] Making decision', [
            'decision_id' => $decisionId,
            'layer' => $layer,
            'decision_type' => $decisionType,
        ]);

        $decision = [
            'decision_id' => $decisionId,
            'stack_id' => $this->stackId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'layer' => $layer,
            'decision_type' => $decisionType,
            'description' => $description,
            'options' => $options,
            'context' => $context,
            'status' => self::DECISION_STATUS_PENDING,
            'selected_option' => null,
            'confidence' => 0.0,
            'rationale' => [],
            'outcome' => null,
            'executed_at' => null,
            'completed_at' => null,
        ];

        $this->activeDecisions[$decisionId] = $decision;

        $selectedOption = $this->evaluateOptions($layer, $decisionType, $options, $context);
        $decision['selected_option'] = $selectedOption['option'];
        $decision['confidence'] = $selectedOption['confidence'];
        $decision['rationale'] = $selectedOption['rationale'];
        $decision['status'] = self::DECISION_STATUS_IN_PROGRESS;

        $this->activeDecisions[$decisionId] = $decision;
        $this->recordDecision($decision);

        Log::info('[DecisionStack] Decision made', [
            'decision_id' => $decisionId,
            'selected_option' => $decision['selected_option'],
            'confidence' => $decision['confidence'],
        ]);

        return $decision;
    }

    protected function evaluateOptions(string $layer, string $decisionType, array $options, array $context): array
    {
        $scoredOptions = [];

        foreach ($options as $optionKey => $option) {
            $score = $this->scoreOption($layer, $decisionType, $option, $context);
            $scoredOptions[] = [
                'option' => $optionKey,
                'option_data' => $option,
                'score' => $score,
            ];
        }

        usort($scoredOptions, fn($a, $b) => $b['score'] <=> $a['score']);

        $bestOption = $scoredOptions[0];
        $confidence = min(0.95, $bestOption['score']);

        return [
            'option' => $bestOption['option'],
            'confidence' => $confidence,
            'rationale' => [
                'top_scoring_option' => $bestOption['option'],
                'score' => $bestOption['score'],
                'competing_options' => array_slice($scoredOptions, 1, 3),
            ],
        ];
    }

    protected function scoreOption(string $layer, string $decisionType, array $option, array $context): float
    {
        $baseScore = 0.5;

        if (isset($option['expected_impact'])) {
            $baseScore += $option['expected_impact'] * 0.3;
        }

        if (isset($option['risk_level'])) {
            $riskPenalty = $option['risk_level'] * 0.2;
            $baseScore -= $riskPenalty;
        }

        if (isset($option['cost'])) {
            $costFactor = min(1.0, $option['cost'] / 10000);
            $baseScore -= $costFactor * 0.15;
        }

        if (isset($option['alignment_with_strategy'])) {
            $baseScore += $option['alignment_with_strategy'] * 0.25;
        }

        if (isset($option['historical_success_rate'])) {
            $baseScore += $option['historical_success_rate'] * 0.2;
        }

        return max(0.0, min(1.0, $baseScore));
    }

    public function executeDecision(string $decisionId): array
    {
        if (!isset($this->activeDecisions[$decisionId])) {
            return [
                'success' => false,
                'error' => 'Decision not found',
            ];
        }

        $decision = &$this->activeDecisions[$decisionId];

        Log::info('[DecisionStack] Executing decision', [
            'decision_id' => $decisionId,
        ]);

        $decision['status'] = self::DECISION_STATUS_EXECUTED;
        $decision['executed_at'] = Carbon::now()->toDateTimeString();

        $this->recordDecision($decision);

        return [
            'success' => true,
            'decision_id' => $decisionId,
            'status' => $decision['status'],
        ];
    }

    public function completeDecision(string $decisionId, string $outcome, array $results = []): array
    {
        if (!isset($this->activeDecisions[$decisionId])) {
            return [
                'success' => false,
                'error' => 'Decision not found',
            ];
        }

        $decision = &$this->activeDecisions[$decisionId];

        Log::info('[DecisionStack] Completing decision', [
            'decision_id' => $decisionId,
            'outcome' => $outcome,
        ]);

        $decision['status'] = self::DECISION_STATUS_COMPLETED;
        $decision['outcome'] = $outcome;
        $decision['results'] = $results;
        $decision['completed_at'] = Carbon::now()->toDateTimeString();

        $this->recordDecision($decision);

        $this->feedbackDecision($decisionId, $outcome, $results);

        return [
            'success' => true,
            'decision_id' => $decisionId,
            'status' => $decision['status'],
            'outcome' => $decision['outcome'],
        ];
    }

    protected function feedbackDecision(string $decisionId, string $outcome, array $results): void
    {
        $decision = $this->activeDecisions[$decisionId] ?? null;

        if (!$decision) {
            return;
        }

        Log::info('[DecisionStack] Decision feedback received', [
            'decision_id' => $decisionId,
            'outcome' => $outcome,
        ]);
    }

    public function failDecision(string $decisionId, string $reason): array
    {
        if (!isset($this->activeDecisions[$decisionId])) {
            return [
                'success' => false,
                'error' => 'Decision not found',
            ];
        }

        $decision = &$this->activeDecisions[$decisionId];

        Log::warning('[DecisionStack] Decision failed', [
            'decision_id' => $decisionId,
            'reason' => $reason,
        ]);

        $decision['status'] = self::DECISION_STATUS_FAILED;
        $decision['failure_reason'] = $reason;
        $decision['completed_at'] = Carbon::now()->toDateTimeString();

        $this->recordDecision($decision);

        return [
            'success' => true,
            'decision_id' => $decisionId,
            'status' => $decision['status'],
            'failure_reason' => $decision['failure_reason'],
        ];
    }

    protected function recordDecision(array $decision): void
    {
        $this->decisionHistory[] = [
            'decision_id' => $decision['decision_id'],
            'layer' => $decision['layer'],
            'decision_type' => $decision['decision_type'],
            'status' => $decision['status'],
            'selected_option' => $decision['selected_option'] ?? null,
            'outcome' => $decision['outcome'] ?? null,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->decisionHistory) > 1000) {
            array_shift($this->decisionHistory);
        }
    }

    public function getActiveDecisions(): array
    {
        return $this->activeDecisions;
    }

    public function getDecision(string $decisionId): ?array
    {
        return $this->activeDecisions[$decisionId] ?? null;
    }

    public function getDecisionHistory(int $limit = 50): array
    {
        return array_slice(array_reverse($this->decisionHistory), 0, $limit);
    }

    public function getDecisionsByLayer(string $layer): array
    {
        return array_filter($this->decisionHistory, fn($d) => $d['layer'] === $layer);
    }

    public function getSuccessRate(): float
    {
        $completed = array_filter($this->decisionHistory, fn($d) => $d['status'] === self::DECISION_STATUS_COMPLETED);
        $totalCompleted = count($completed);

        if ($totalCompleted === 0) {
            return 0.0;
        }

        $successful = array_filter($completed, fn($d) => $d['outcome'] === self::OUTCOME_SUCCESS);
        $partial = array_filter($completed, fn($d) => $d['outcome'] === self::OUTCOME_PARTIAL);

        return round((count($successful) + (count($partial) * 0.5)) / $totalCompleted * 100, 2);
    }

    public function getDecisionLayers(): array
    {
        return $this->decisionLayers;
    }

    public function toArray(): array
    {
        return [
            'stack_id' => $this->stackId,
            'decision_layers' => $this->decisionLayers,
            'active_decisions_count' => count($this->activeDecisions),
            'history_count' => count($this->decisionHistory),
            'success_rate' => $this->getSuccessRate(),
        ];
    }
}
