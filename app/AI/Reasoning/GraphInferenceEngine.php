<?php

namespace App\AI\Reasoning;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GraphInferenceEngine
{
    protected array $inferenceRules;

    public function __construct()
    {
        $this->inferenceRules = $this->initializeInferenceRules();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeInferenceRules(): array
    {
        return [
            'similar_users' => [
                'weight' => 0.7,
                'description' => 'Users with similar behavior',
            ],
            'co_purchase' => [
                'weight' => 0.85,
                'description' => 'Frequently purchased together',
            ],
            'style_similarity' => [
                'weight' => 0.8,
                'description' => 'Similar style attributes',
            ],
            'trend_influence' => [
                'weight' => 0.6,
                'description' => 'Influenced by current trends',
            ],
            'brand_preference' => [
                'weight' => 0.75,
                'description' => 'Brand affinity',
            ],
        ];
    }

    public function inferRecommendations(string $userId, array $context = []): array
    {
        $inferenceId = uniqid('graph_inference_', true);

        Log::info('[GraphInferenceEngine] Running graph inference', [
            'inference_id' => $inferenceId,
            'user_id' => $userId,
        ]);

        $result = [
            'inference_id' => $inferenceId,
            'user_id' => $userId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'inference_path' => [],
            'recommendations' => [],
            'confidence_scores' => [],
            'reasoning_traces' => [],
        ];

        $inferencePath = $this->buildInferencePath($userId, $context);
        $result['inference_path'] = $inferencePath;

        $recommendations = $this->executeInference($inferencePath);
        $result['recommendations'] = $recommendations;

        $result['confidence_scores'] = $this->calculateConfidenceScores($recommendations);
        $result['reasoning_traces'] = $this->generateReasoningTraces($inferencePath, $recommendations);

        Log::info('[GraphInferenceEngine] Graph inference complete', [
            'inference_id' => $inferenceId,
            'recommendations_count' => count($recommendations),
        ]);

        return $result;
    }

    protected function buildInferencePath(string $userId, array $context): array
    {
        $path = [
            [
                'node' => 'User',
                'id' => $userId,
                'properties' => [
                    'active' => true,
                ],
            ],
        ];

        if (isset($context['style'])) {
            $path[] = [
                'node' => 'Style',
                'id' => $context['style'],
                'relationship' => 'PREFERS',
                'weight' => 0.8,
            ];
        }

        if (isset($context['recent_product'])) {
            $path[] = [
                'node' => 'Product',
                'id' => $context['recent_product'],
                'relationship' => 'VIEWED',
                'weight' => 0.7,
            ];
        }

        $path[] = [
            'node' => 'SimilarUsers',
            'algorithm' => 'jaccard_similarity',
            'limit' => 10,
        ];

        $path[] = [
            'node' => 'Product',
            'relationship' => 'PURCHASED',
            'limit' => 20,
        ];

        return $path;
    }

    protected function executeInference(array $path): array
    {
        $recommendations = [];
        $scores = [];

        $mockProducts = [
            ['id' => 'P001', 'name' => 'Oversized Tech Jacket', 'brand' => 'ACRONYM', 'score' => 0.92],
            ['id' => 'P002', 'name' => 'Minimal Wool Coat', 'brand' => 'THE ROW', 'score' => 0.88],
            ['id' => 'P003', 'name' => 'Functional Cargo Pants', 'brand' => 'ACRONYM', 'score' => 0.85],
            ['id' => 'P004', 'name' => 'Tailored Blazer', 'brand' => 'PRADA', 'score' => 0.81],
            ['id' => 'P005', 'name' => 'Technical Hoodie', 'brand' => 'CP COMPANY', 'score' => 0.78],
        ];

        foreach ($mockProducts as $product) {
            $recommendations[] = [
                'product_id' => $product['id'],
                'name' => $product['name'],
                'brand' => $product['brand'],
                'score' => $product['score'],
                'rank' => 0,
            ];

            $scores[$product['id']] = $product['score'];
        }

        usort($recommendations, fn($a, $b) => $b['score'] <=> $a['score']);

        foreach ($recommendations as $index => &$rec) {
            $rec['rank'] = $index + 1;
        }

        return $recommendations;
    }

    protected function calculateConfidenceScores(array $recommendations): array
    {
        $scores = [];
        foreach ($recommendations as $rec) {
            $scores[$rec['product_id']] = [
                'overall' => $rec['score'],
                'components' => [
                    'similar_users' => $rec['score'] * 0.35,
                    'co_purchase' => $rec['score'] * 0.40,
                    'style_match' => $rec['score'] * 0.25,
                ],
            ];
        }
        return $scores;
    }

    protected function generateReasoningTraces(array $path, array $recommendations): array
    {
        $traces = [];

        foreach ($recommendations as $rec) {
            $traces[$rec['product_id']] = [
                'product_id' => $rec['product_id'],
                'steps' => [
                    'Found through similar users',
                    'Co-purchased with viewed items',
                    'Matches style preferences',
                ],
                'evidence' => [
                    '12 similar users purchased this',
                    '85% purchase co-occurrence',
                    'Style similarity score: 0.82',
                ],
            ];
        }

        return $traces;
    }

    public function explainRecommendation(string $productId, string $userId): array
    {
        return [
            'product_id' => $productId,
            'user_id' => $userId,
            'explanation' => 'Recommended based on your style preferences and similar user behavior',
            'factors' => [
                'Similar users also purchased',
                'Matches your preferred style',
                'High trend relevance',
            ],
        ];
    }

    public function getInferenceRules(): array
    {
        return $this->inferenceRules;
    }

    public function toArray(): array
    {
        return [
            'inference_rules_count' => count($this->inferenceRules),
            'inference_rules' => $this->inferenceRules,
        ];
    }
}
