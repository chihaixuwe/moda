<?php

namespace App\AI\Reality\Causality;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CausalityEngine
{
    protected string $engineId;
    protected array $causalGraph;
    protected array $config;
    protected array $inferenceHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('causality_', true);
        $this->causalGraph = $this->initializeCausalGraph();
        $this->config = array_merge([
            'causality_depth' => 5,
            'confidence_threshold' => 0.7,
        ], $config);
        $this->inferenceHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    protected function initializeCausalGraph(): array
    {
        return [
            'capital_flow_velocity' => [
                'causes' => ['interest_rate', 'market_sentiment'],
                'effects' => ['supply_chain_break', 'inflation', 'investment_level'],
            ],
            'tech_advancement' => [
                'causes' => ['rnd_spending', 'knowledge_stock'],
                'effects' => ['labor_displacement', 'productivity_growth', 'new_industries'],
            ],
            'demand_spike' => [
                'causes' => ['population_growth', 'income_rise', 'market_sentiment'],
                'effects' => ['price_inflation', 'inventory_depletion', 'supply_strain'],
            ],
            'supply_shortage' => [
                'causes' => ['resource_scarcity', 'logistics_disruption', 'labor_strike'],
                'effects' => ['price_spike', 'production_slowdown', 'rationing'],
            ],
            'market_sentiment' => [
                'causes' => ['news_events', 'policy_changes', 'past_performance'],
                'effects' => ['investment_decisions', 'consumer_spending', 'capital_flows'],
            ],
        ];
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function infer(array $state): array
    {
        Log::info("[CausalityEngine] Starting causal inference", [
            'engine_id' => $this->engineId,
        ]);

        $inference = [
            'inference_id' => uniqid('inference_', true),
            'inferred_at' => Carbon::now()->toDateTimeString(),
            'cause_graph' => [],
            'dominant_cause' => null,
            'causal_chains' => [],
            'risk_scenarios' => [],
            'opportunity_scenarios' => [],
        ];

        $inference['cause_graph'] = $this->extractCausalRelationships($state);
        $inference['dominant_cause'] = $this->identifyDominantCause($state, $inference['cause_graph']);
        $inference['causal_chains'] = $this->buildCausalChains($state, $inference['cause_graph']);
        $inference['risk_scenarios'] = $this->identifyRiskScenarios($state, $inference['causal_chains']);
        $inference['opportunity_scenarios'] = $this->identifyOpportunityScenarios($state, $inference['causal_chains']);

        $this->inferenceHistory[] = $inference;
        $this->updatedAt = Carbon::now();

        Log::info("[CausalityEngine] Causal inference complete", [
            'inference_id' => $inference['inference_id'],
            'dominant_cause' => $inference['dominant_cause'],
        ]);

        return $inference;
    }

    protected function extractCausalRelationships(array $state): array
    {
        $relationships = [];

        $capitalVelocity = $state['capital_layer']['capital_velocity'] ?? 1.0;
        if ($capitalVelocity < 0.8) {
            $relationships[] = [
                'cause' => 'low_capital_velocity',
                'effect' => 'supply_chain_stagnation',
                'confidence' => 0.8,
                'description' => 'Slow capital flow is causing supply chain stagnation',
            ];
        }

        $systemicRisk = $state['risk_layer']['systemic_risk'] ?? 0.1;
        if ($systemicRisk > 0.3) {
            $relationships[] = [
                'cause' => 'high_systemic_risk',
                'effect' => 'market_volatility',
                'confidence' => 0.9,
                'description' => 'High systemic risk is causing market volatility',
            ];
        }

        $techIntensity = $state['industrial_layer']['tech_intensity'] ?? 0.3;
        if ($techIntensity > 0.5) {
            $relationships[] = [
                'cause' => 'high_tech_intensity',
                'effect' => 'productivity_growth',
                'confidence' => 0.75,
                'description' => 'High tech intensity is driving productivity growth',
            ];
        }

        $resourceScarcity = $state['resource_layer']['resource_scarcity'] ?? 0.1;
        if ($resourceScarcity > 0.3) {
            $relationships[] = [
                'cause' => 'resource_scarcity',
                'effect' => 'price_inflation',
                'confidence' => 0.85,
                'description' => 'Resource scarcity is causing price inflation',
            ];
        }

        return $relationships;
    }

    protected function identifyDominantCause(array $state, array $causeGraph): ?string
    {
        if (empty($causeGraph)) {
            return 'market_equilibrium';
        }

        usort($causeGraph, function ($a, $b) {
            return $b['confidence'] <=> $a['confidence'];
        });

        return $causeGraph[0]['cause'] ?? null;
    }

    protected function buildCausalChains(array $state, array $causeGraph): array
    {
        $chains = [];

        foreach ($causeGraph as $relationship) {
            $chain = [
                'root_cause' => $relationship['cause'],
                'intermediate_steps' => [],
                'final_effect' => $relationship['effect'],
                'confidence' => $relationship['confidence'],
            ];

            if ($relationship['cause'] === 'low_capital_velocity') {
                $chain['intermediate_steps'] = [
                    'reduced_investment',
                    'supply_chain_slowdown',
                    'inventory_shortage',
                ];
            } elseif ($relationship['cause'] === 'high_systemic_risk') {
                $chain['intermediate_steps'] = [
                    'capital_flight',
                    'liquidity_crunch',
                    'credit_tightening',
                ];
            }

            $chains[] = $chain;
        }

        return $chains;
    }

    protected function identifyRiskScenarios(array $state, array $causalChains): array
    {
        $risks = [];

        $systemicRisk = $state['risk_layer']['systemic_risk'] ?? 0.1;
        if ($systemicRisk > 0.4) {
            $risks[] = [
                'scenario' => 'market_collapse',
                'probability' => 0.7,
                'impact' => 'critical',
                'description' => 'Systemic risk exceeds threshold - market collapse possible',
            ];
        }

        $capitalVelocity = $state['capital_layer']['capital_velocity'] ?? 1.0;
        if ($capitalVelocity < 0.6) {
            $risks[] = [
                'scenario' => 'liquidity_crisis',
                'probability' => 0.6,
                'impact' => 'high',
                'description' => 'Capital velocity too low - liquidity crisis risk',
            ];
        }

        $resourceScarcity = $state['resource_layer']['resource_scarcity'] ?? 0.1;
        if ($resourceScarcity > 0.5) {
            $risks[] = [
                'scenario' => 'supply_chain_break',
                'probability' => 0.8,
                'impact' => 'critical',
                'description' => 'Resource scarcity critical - supply chain break imminent',
            ];
        }

        return $risks;
    }

    protected function identifyOpportunityScenarios(array $state, array $causalChains): array
    {
        $opportunities = [];

        $techIntensity = $state['industrial_layer']['tech_intensity'] ?? 0.3;
        if ($techIntensity > 0.4) {
            $opportunities[] = [
                'scenario' => 'tech_boom',
                'probability' => 0.65,
                'upside' => 'high',
                'description' => 'Tech intensity rising - tech boom opportunity',
            ];
        }

        $marketLiquidity = $state['capital_layer']['market_liquidity'] ?? 0.8;
        if ($marketLiquidity > 0.7) {
            $opportunities[] = [
                'scenario' => 'investment_surge',
                'probability' => 0.7,
                'upside' => 'medium',
                'description' => 'Market liquidity high - investment surge possible',
            ];
        }

        return $opportunities;
    }

    public function getInferenceHistory(): array
    {
        return $this->inferenceHistory;
    }

    public function getLatestInference(): ?array
    {
        return end($this->inferenceHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'causal_graph' => $this->causalGraph,
            'config' => $this->config,
            'inference_history_count' => count($this->inferenceHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Causality Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Inference History: " . count($this->inferenceHistory) . "\n";

        $latest = $this->getLatestInference();
        if ($latest) {
            $text .= "\nLatest Inference:\n";
            $text .= "  Dominant Cause: {$latest['dominant_cause']}\n";
            $text .= "  Causal Chains: " . count($latest['causal_chains']) . "\n";
            $text .= "  Risk Scenarios: " . count($latest['risk_scenarios']) . "\n";
            $text .= "  Opportunity Scenarios: " . count($latest['opportunity_scenarios']) . "\n";
        }

        return $text;
    }
}
