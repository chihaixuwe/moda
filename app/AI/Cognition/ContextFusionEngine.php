<?php

namespace App\AI\Cognition;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ContextFusionEngine
{
    protected string $fusionId;

    protected array $contextSources;

    protected array $fusionStrategies;

    protected array $fusionHistory;

    public const SOURCE_GRAPH = 'graph';
    public const SOURCE_MEMORY = 'memory';
    public const SOURCE_VECTOR = 'vector';
    public const SOURCE_BEHAVIOR = 'behavior';
    public const SOURCE_CONVERSATION = 'conversation';
    public const SOURCE_TREND = 'trend';
    public const SOURCE_USER_PROFILE = 'user_profile';
    public const SOURCE_ENVIRONMENT = 'environment';

    public const FUSION_STRATEGY_WEIGHTED = 'weighted';
    public const FUSION_STRATEGY_ATTENTION = 'attention';
    public const FUSION_STRATEGY_HIERARCHICAL = 'hierarchical';
    public const FUSION_STRATEGY_RECURSIVE = 'recursive';

    public function __construct()
    {
        $this->fusionId = uniqid('context_fusion_', true);
        $this->contextSources = $this->initializeContextSources();
        $this->fusionStrategies = $this->initializeFusionStrategies();
        $this->fusionHistory = [];

        Log::info('[ContextFusionEngine] Context Fusion Engine initialized', [
            'fusion_id' => $this->fusionId,
        ]);
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeContextSources(): array
    {
        return [
            self::SOURCE_GRAPH => [
                'weight' => 0.25,
                'description' => 'Knowledge graph relationships and connections',
                'priority' => 'high',
            ],
            self::SOURCE_MEMORY => [
                'weight' => 0.20,
                'description' => 'Long-term user memory and preferences',
                'priority' => 'high',
            ],
            self::SOURCE_VECTOR => [
                'weight' => 0.18,
                'description' => 'Semantic and visual embeddings',
                'priority' => 'medium',
            ],
            self::SOURCE_BEHAVIOR => [
                'weight' => 0.15,
                'description' => 'Recent user behavior and interactions',
                'priority' => 'high',
            ],
            self::SOURCE_CONVERSATION => [
                'weight' => 0.10,
                'description' => 'Current and recent conversation context',
                'priority' => 'very_high',
            ],
            self::SOURCE_TREND => [
                'weight' => 0.07,
                'description' => 'Current fashion and market trends',
                'priority' => 'medium',
            ],
            self::SOURCE_USER_PROFILE => [
                'weight' => 0.03,
                'description' => 'Static user profile and demographics',
                'priority' => 'low',
            ],
            self::SOURCE_ENVIRONMENT => [
                'weight' => 0.02,
                'description' => 'Time, location, weather, and season',
                'priority' => 'low',
            ],
        ];
    }

    protected function initializeFusionStrategies(): array
    {
        return [
            self::FUSION_STRATEGY_WEIGHTED => [
                'name' => 'Weighted Fusion',
                'description' => 'Linear weighted combination of all sources',
                'complexity' => 'low',
                'best_for' => ['stable_context', 'routine_interactions'],
            ],
            self::FUSION_STRATEGY_ATTENTION => [
                'name' => 'Attention-based Fusion',
                'description' => 'Dynamic attention weights based on current task',
                'complexity' => 'medium',
                'best_for' => ['complex_queries', 'unusual_situations'],
            ],
            self::FUSION_STRATEGY_HIERARCHICAL => [
                'name' => 'Hierarchical Fusion',
                'description' => 'Multi-level fusion with nested contexts',
                'complexity' => 'high',
                'best_for' => ['deep_reasoning', 'long_term_planning'],
            ],
            self::FUSION_STRATEGY_RECURSIVE => [
                'name' => 'Recursive Fusion',
                'description' => 'Iterative fusion with feedback loops',
                'complexity' => 'very_high',
                'best_for' => ['self_evolution', 'strategic_thinking'],
            ],
        ];
    }

    public function fuse(array $contextSources, string $strategy = self::FUSION_STRATEGY_WEIGHTED, array $options = []): array
    {
        $fusionId = uniqid('fusion_', true);

        Log::info('[ContextFusionEngine] Fusing context sources', [
            'fusion_id' => $fusionId,
            'strategy' => $strategy,
            'sources_count' => count($contextSources),
        ]);

        $fusion = [
            'fusion_id' => $fusionId,
            'engine_id' => $this->fusionId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'strategy' => $strategy,
            'sources_provided' => array_keys($contextSources),
            'fused_context' => null,
            'source_contributions' => [],
            'confidence' => 0.0,
        ];

        try {
            switch ($strategy) {
                case self::FUSION_STRATEGY_WEIGHTED:
                    $fusionResult = $this->weightedFusion($contextSources);
                    break;
                case self::FUSION_STRATEGY_ATTENTION:
                    $fusionResult = $this->attentionFusion($contextSources, $options);
                    break;
                case self::FUSION_STRATEGY_HIERARCHICAL:
                    $fusionResult = $this->hierarchicalFusion($contextSources);
                    break;
                case self::FUSION_STRATEGY_RECURSIVE:
                    $fusionResult = $this->recursiveFusion($contextSources, $options);
                    break;
                default:
                    $fusionResult = $this->weightedFusion($contextSources);
            }

            $fusion['fused_context'] = $fusionResult['context'];
            $fusion['source_contributions'] = $fusionResult['contributions'];
            $fusion['confidence'] = $fusionResult['confidence'];
        } catch (\Exception $e) {
            Log::error('[ContextFusionEngine] Context fusion failed', [
                'fusion_id' => $fusionId,
                'error' => $e->getMessage(),
            ]);

            $fusion['error'] = $e->getMessage();
            $fusion['confidence'] = 0.3;
        }

        $this->recordFusion($fusion);

        Log::info('[ContextFusionEngine] Context fusion complete', [
            'fusion_id' => $fusionId,
            'confidence' => $fusion['confidence'],
        ]);

        return $fusion;
    }

    protected function weightedFusion(array $contextSources): array
    {
        $fused = [];
        $contributions = [];
        $totalWeight = 0;

        foreach ($this->contextSources as $sourceName => $sourceConfig) {
            if (isset($contextSources[$sourceName])) {
                $sourceData = $contextSources[$sourceName];
                $weight = $sourceConfig['weight'];
                $totalWeight += $weight;

                foreach ($sourceData as $key => $value) {
                    if (!isset($fused[$key])) {
                        $fused[$key] = ['value' => null, 'total_weight' => 0];
                    }

                    if (is_numeric($value)) {
                        $fused[$key]['value'] = ($fused[$key]['value'] ?? 0) + ($value * $weight);
                        $fused[$key]['total_weight'] += $weight;
                    } else {
                        $fused[$key]['value'] = $value;
                        $fused[$key]['total_weight'] = $weight;
                    }
                }

                $contributions[$sourceName] = [
                    'weight' => $weight,
                    'data_points' => count($sourceData),
                ];
            }
        }

        foreach ($fused as $key => &$value) {
            if ($value['total_weight'] > 0 && is_numeric($value['value'])) {
                $value['value'] = $value['value'] / $value['total_weight'];
            }
        }

        $normalizedFused = [];
        foreach ($fused as $key => $value) {
            $normalizedFused[$key] = $value['value'];
        }

        return [
            'context' => $normalizedFused,
            'contributions' => $contributions,
            'confidence' => min(0.95, 0.5 + ($totalWeight * 0.5)),
        ];
    }

    protected function attentionFusion(array $contextSources, array $options = []): array
    {
        $task = $options['task'] ?? 'general';
        $attentionWeights = $this->calculateAttentionWeights($task);

        $weightedSources = [];
        foreach ($contextSources as $sourceName => $sourceData) {
            $attentionWeight = $attentionWeights[$sourceName] ?? $this->contextSources[$sourceName]['weight'] ?? 0.1;
            $weightedSources[$sourceName] = [
                'data' => $sourceData,
                'attention_weight' => $attentionWeight,
            ];
        }

        return $this->weightedFusion($contextSources);
    }

    protected function hierarchicalFusion(array $contextSources): array
    {
        $tier1 = $this->weightedFusion([
            self::SOURCE_CONVERSATION => $contextSources[self::SOURCE_CONVERSATION] ?? [],
            self::SOURCE_BEHAVIOR => $contextSources[self::SOURCE_BEHAVIOR] ?? [],
        ]);

        $tier2 = $this->weightedFusion([
            self::SOURCE_GRAPH => $contextSources[self::SOURCE_GRAPH] ?? [],
            self::SOURCE_MEMORY => $contextSources[self::SOURCE_MEMORY] ?? [],
        ]);

        $tier3 = $this->weightedFusion([
            self::SOURCE_VECTOR => $contextSources[self::SOURCE_VECTOR] ?? [],
            self::SOURCE_TREND => $contextSources[self::SOURCE_TREND] ?? [],
        ]);

        $final = $this->weightedFusion([
            'immediate' => $tier1['context'],
            'long_term' => $tier2['context'],
            'external' => $tier3['context'],
        ]);

        return $final;
    }

    protected function recursiveFusion(array $contextSources, array $options = []): array
    {
        $maxIterations = $options['max_iterations'] ?? 3;
        $previousFusion = null;
        $currentContext = $contextSources;

        for ($i = 0; $i < $maxIterations; $i++) {
            $fusionResult = $this->weightedFusion($currentContext);

            if ($previousFusion && $this->isConverged($previousFusion, $fusionResult)) {
                break;
            }

            $previousFusion = $fusionResult;

            $currentContext = array_merge($contextSources, [
                'self_fusion' => $fusionResult['context'],
            ]);
        }

        return $previousFusion ?? $this->weightedFusion($contextSources);
    }

    protected function calculateAttentionWeights(string $task): array
    {
        $taskWeights = [
            'style_recommendation' => [
                self::SOURCE_CONVERSATION => 0.25,
                self::SOURCE_MEMORY => 0.25,
                self::SOURCE_GRAPH => 0.20,
                self::SOURCE_VECTOR => 0.15,
                self::SOURCE_TREND => 0.10,
                self::SOURCE_BEHAVIOR => 0.05,
            ],
            'product_search' => [
                self::SOURCE_CONVERSATION => 0.30,
                self::SOURCE_VECTOR => 0.25,
                self::SOURCE_GRAPH => 0.20,
                self::SOURCE_BEHAVIOR => 0.15,
                self::SOURCE_TREND => 0.10,
            ],
            'default' => $this->contextSources,
        ];

        return $taskWeights[$task] ?? $taskWeights['default'];
    }

    protected function isConverged(array $previous, array $current): bool
    {
        if (!isset($previous['context']) || !isset($current['context'])) {
            return false;
        }

        $previousKeys = array_keys($previous['context']);
        $currentKeys = array_keys($current['context']);

        if (count(array_diff($previousKeys, $currentKeys)) > 2) {
            return false;
        }

        return true;
    }

    protected function recordFusion(array $fusion): void
    {
        $this->fusionHistory[] = [
            'fusion_id' => $fusion['fusion_id'],
            'strategy' => $fusion['strategy'],
            'confidence' => $fusion['confidence'],
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->fusionHistory) > 1000) {
            array_shift($this->fusionHistory);
        }
    }

    public function getFusionStrategies(): array
    {
        return $this->fusionStrategies;
    }

    public function getContextSources(): array
    {
        return $this->contextSources;
    }

    public function getRecentFusions(int $limit = 10): array
    {
        return array_slice(array_reverse($this->fusionHistory), 0, $limit);
    }

    public function toArray(): array
    {
        return [
            'fusion_id' => $this->fusionId,
            'context_sources_count' => count($this->contextSources),
            'fusion_strategies_count' => count($this->fusionStrategies),
            'history_count' => count($this->fusionHistory),
            'context_sources' => $this->contextSources,
            'fusion_strategies' => $this->fusionStrategies,
        ];
    }
}
