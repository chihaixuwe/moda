<?php

namespace App\AI\Reasoning;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SemanticFusionEngine
{
    protected array $fusionStrategies;

    public function __construct()
    {
        $this->fusionStrategies = $this->initializeFusionStrategies();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeFusionStrategies(): array
    {
        return [
            'weighted_average' => [
                'name' => 'Weighted Average',
                'description' => 'Fuse using weighted average',
                'applicable_to' => ['embeddings', 'scores'],
            ],
            'concatenation' => [
                'name' => 'Concatenation',
                'description' => 'Concatenate vectors',
                'applicable_to' => ['embeddings'],
            ],
            'cross_attention' => [
                'name' => 'Cross Attention',
                'description' => 'Attention-based fusion',
                'applicable_to' => ['text', 'vision'],
            ],
            'late_fusion' => [
                'name' => 'Late Fusion',
                'description' => 'Fuse at decision level',
                'applicable_to' => ['recommendations'],
            ],
        ];
    }

    public function fuse(array $sources, string $strategy = 'weighted_average'): array
    {
        $fusionId = uniqid('semantic_fusion_', true);

        Log::info('[SemanticFusionEngine] Fusing semantic sources', [
            'fusion_id' => $fusionId,
            'strategy' => $strategy,
            'sources_count' => count($sources),
        ]);

        $result = [
            'fusion_id' => $fusionId,
            'strategy' => $strategy,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'sources' => array_keys($sources),
            'fused_result' => null,
            'confidence' => 0.0,
        ];

        try {
            switch ($strategy) {
                case 'weighted_average':
                    $result['fused_result'] = $this->weightedAverageFusion($sources);
                    break;
                case 'concatenation':
                    $result['fused_result'] = $this->concatenationFusion($sources);
                    break;
                case 'late_fusion':
                    $result['fused_result'] = $this->lateFusion($sources);
                    break;
                default:
                    $result['fused_result'] = $this->weightedAverageFusion($sources);
            }

            $result['confidence'] = $this->calculateFusionConfidence($sources);
        } catch (\Exception $e) {
            Log::error('[SemanticFusionEngine] Fusion failed', [
                'fusion_id' => $fusionId,
                'error' => $e->getMessage(),
            ]);
            $result['error'] = $e->getMessage();
        }

        Log::info('[SemanticFusionEngine] Semantic fusion complete', [
            'fusion_id' => $fusionId,
            'confidence' => $result['confidence'],
        ]);

        return $result;
    }

    protected function weightedAverageFusion(array $sources): array
    {
        $totalWeight = 0;
        $weightedSum = [];

        foreach ($sources as $sourceName => $sourceData) {
            $weight = $sourceData['weight'] ?? 1.0;
            $totalWeight += $weight;

            if (isset($sourceData['vector'])) {
                foreach ($sourceData['vector'] as $key => $value) {
                    if (!isset($weightedSum[$key])) {
                        $weightedSum[$key] = 0;
                    }
                    $weightedSum[$key] += $value * $weight;
                }
            }

            if (isset($sourceData['scores'])) {
                foreach ($sourceData['scores'] as $key => $value) {
                    if (!isset($weightedSum[$key])) {
                        $weightedSum[$key] = 0;
                    }
                    $weightedSum[$key] += $value * $weight;
                }
            }
        }

        if ($totalWeight > 0) {
            foreach ($weightedSum as $key => $value) {
                $weightedSum[$key] = $value / $totalWeight;
            }
        }

        return $weightedSum;
    }

    protected function concatenationFusion(array $sources): array
    {
        $fusedVector = [];

        foreach ($sources as $sourceName => $sourceData) {
            if (isset($sourceData['vector'])) {
                $fusedVector = array_merge($fusedVector, $sourceData['vector']);
            }
        }

        return [
            'vector' => $fusedVector,
            'dimension' => count($fusedVector),
        ];
    }

    protected function lateFusion(array $sources): array
    {
        $fusedScores = [];

        foreach ($sources as $sourceName => $sourceData) {
            if (isset($sourceData['recommendations'])) {
                foreach ($sourceData['recommendations'] as $rec) {
                    $productId = $rec['product_id'] ?? null;
                    $score = $rec['score'] ?? 0;
                    $weight = $sourceData['weight'] ?? 1.0;

                    if (!$productId) {
                        continue;
                    }

                    if (!isset($fusedScores[$productId])) {
                        $fusedScores[$productId] = [
                            'product_id' => $productId,
                            'total_score' => 0,
                            'total_weight' => 0,
                            'sources' => [],
                        ];
                    }

                    $fusedScores[$productId]['total_score'] += $score * $weight;
                    $fusedScores[$productId]['total_weight'] += $weight;
                    $fusedScores[$productId]['sources'][] = [
                        'source' => $sourceName,
                        'score' => $score,
                        'weight' => $weight,
                    ];
                }
            }
        }

        $recommendations = [];
        foreach ($fusedScores as $productId => $data) {
            if ($data['total_weight'] > 0) {
                $recommendations[] = [
                    'product_id' => $productId,
                    'fused_score' => $data['total_score'] / $data['total_weight'],
                    'sources' => $data['sources'],
                ];
            }
        }

        usort($recommendations, fn($a, $b) => $b['fused_score'] <=> $a['fused_score']);

        return [
            'recommendations' => $recommendations,
            'total_fused' => count($recommendations),
        ];
    }

    protected function calculateFusionConfidence(array $sources): float
    {
        $sourceCount = count($sources);
        if ($sourceCount === 0) {
            return 0.0;
        }

        $baseConfidence = 0.5;
        $sourceBoost = min(0.3, $sourceCount * 0.1);

        $qualitySum = 0;
        foreach ($sources as $sourceData) {
            $qualitySum += $sourceData['quality'] ?? 0.8;
        }
        $avgQuality = $qualitySum / $sourceCount;

        return min(0.98, $baseConfidence + $sourceBoost + ($avgQuality * 0.2));
    }

    public function getAvailableStrategies(): array
    {
        return array_keys($this->fusionStrategies);
    }

    public function getStrategyInfo(string $strategy): ?array
    {
        return $this->fusionStrategies[$strategy] ?? null;
    }

    public function toArray(): array
    {
        return [
            'fusion_strategies_count' => count($this->fusionStrategies),
            'available_strategies' => $this->getAvailableStrategies(),
            'strategies' => $this->fusionStrategies,
        ];
    }
}
