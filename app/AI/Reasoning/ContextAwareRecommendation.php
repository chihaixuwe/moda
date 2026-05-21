<?php

namespace App\AI\Reasoning;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ContextAwareRecommendation
{
    protected array $contextFactors;

    protected array $contextWeights;

    public function __construct()
    {
        $this->contextFactors = $this->initializeContextFactors();
        $this->contextWeights = $this->initializeContextWeights();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeContextFactors(): array
    {
        return [
            'time' => [
                'morning' => ['bright', 'casual', 'comfortable'],
                'afternoon' => ['versatile', 'practical'],
                'evening' => ['elegant', 'sophisticated', 'dark'],
                'night' => ['bold', 'statement'],
            ],
            'day_of_week' => [
                'weekday' => ['professional', 'practical'],
                'weekend' => ['relaxed', 'casual', 'expressive'],
            ],
            'season' => [
                'spring' => ['light', 'colorful', 'layered'],
                'summer' => ['lightweight', 'breathable', 'bright'],
                'autumn' => ['warm', 'layered', 'earthy'],
                'winter' => ['heavy', 'warm', 'dark'],
            ],
            'weather' => [
                'sunny' => ['light', 'bright', 'casual'],
                'rainy' => ['waterproof', 'practical', 'dark'],
                'cold' => ['warm', 'layered', 'heavy'],
                'hot' => ['lightweight', 'breathable', 'light'],
            ],
            'occasion' => [
                'work' => ['professional', 'conservative', 'tailored'],
                'party' => ['bold', 'statement', 'elegant'],
                'casual' => ['relaxed', 'comfortable', 'practical'],
                'date' => ['attractive', 'confident', 'stylish'],
                'formal' => ['elegant', 'sophisticated', 'tailored'],
            ],
            'mood' => [
                'confident' => ['bold', 'statement', 'powerful'],
                'relaxed' => ['comfortable', 'casual', 'soft'],
                'adventurous' => ['experimental', 'bold', 'unique'],
                'minimal' => ['simple', 'clean', 'minimal'],
            ],
            'location' => [
                'office' => ['professional', 'tailored', 'conservative'],
                'city' => ['stylish', 'practical', 'versatile'],
                'beach' => ['light', 'casual', 'breathable'],
                'mountain' => ['warm', 'layered', 'practical'],
            ],
        ];
    }

    protected function initializeContextWeights(): array
    {
        return [
            'time' => 0.15,
            'day_of_week' => 0.10,
            'season' => 0.20,
            'weather' => 0.15,
            'occasion' => 0.25,
            'mood' => 0.10,
            'location' => 0.05,
        ];
    }

    public function recommend(string $userId, array $context, array $candidates = []): array
    {
        $recommendationId = uniqid('context_rec_', true);

        Log::info('[ContextAwareRecommendation] Generating context-aware recommendations', [
            'recommendation_id' => $recommendationId,
            'user_id' => $userId,
            'context_keys' => array_keys($context),
        ]);

        $result = [
            'recommendation_id' => $recommendationId,
            'user_id' => $userId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'context_analysis' => [],
            'contextual_factors' => [],
            'scored_candidates' => [],
            'final_recommendations' => [],
            'context_confidence' => 0.0,
        ];

        $contextAnalysis = $this->analyzeContext($context);
        $result['context_analysis'] = $contextAnalysis;

        $contextualFactors = $this->extractContextualFactors($contextAnalysis);
        $result['contextual_factors'] = $contextualFactors;

        $scoredCandidates = $this->scoreCandidates($candidates, $contextualFactors);
        $result['scored_candidates'] = $scoredCandidates;

        $finalRecommendations = $this->selectTopRecommendations($scoredCandidates, $context);
        $result['final_recommendations'] = $finalRecommendations;

        $result['context_confidence'] = $this->calculateContextConfidence($context);

        Log::info('[ContextAwareRecommendation] Context-aware recommendations complete', [
            'recommendation_id' => $recommendationId,
            'recommendations_count' => count($finalRecommendations),
            'confidence' => $result['context_confidence'],
        ]);

        return $result;
    }

    protected function analyzeContext(array $context): array
    {
        $analysis = [
            'time' => $this->getTimeContext(),
            'day_of_week' => $this->getDayOfWeekContext(),
            'season' => $this->getSeasonContext(),
            'weather' => $context['weather'] ?? 'sunny',
            'occasion' => $context['occasion'] ?? 'casual',
            'mood' => $context['mood'] ?? 'relaxed',
            'location' => $context['location'] ?? 'city',
        ];

        return $analysis;
    }

    protected function getTimeContext(): string
    {
        $hour = Carbon::now()->hour;

        if ($hour >= 6 && $hour < 12) {
            return 'morning';
        }

        if ($hour >= 12 && $hour < 17) {
            return 'afternoon';
        }

        if ($hour >= 17 && $hour < 21) {
            return 'evening';
        }

        return 'night';
    }

    protected function getDayOfWeekContext(): string
    {
        $dayOfWeek = Carbon::now()->dayOfWeek;

        if ($dayOfWeek >= 1 && $dayOfWeek <= 5) {
            return 'weekday';
        }

        return 'weekend';
    }

    protected function getSeasonContext(): string
    {
        $month = Carbon::now()->month;

        if ($month >= 3 && $month <= 5) {
            return 'spring';
        }

        if ($month >= 6 && $month <= 8) {
            return 'summer';
        }

        if ($month >= 9 && $month <= 11) {
            return 'autumn';
        }

        return 'winter';
    }

    protected function extractContextualFactors(array $contextAnalysis): array
    {
        $factors = [];

        foreach ($contextAnalysis as $contextType => $contextValue) {
            if (isset($this->contextFactors[$contextType][$contextValue])) {
                $factors = array_merge($factors, $this->contextFactors[$contextType][$contextValue]);
            }
        }

        return array_unique($factors);
    }

    protected function scoreCandidates(array $candidates, array $contextualFactors): array
    {
        if (empty($candidates)) {
            $candidates = $this->getDefaultCandidates();
        }

        $scored = [];

        foreach ($candidates as $candidate) {
            $score = $this->calculateCandidateScore($candidate, $contextualFactors);
            $scored[] = [
                'product_id' => $candidate['id'] ?? uniqid('prod_'),
                'name' => $candidate['name'] ?? 'Unknown',
                'score' => $score,
                'matching_factors' => $this->getMatchingFactors($candidate, $contextualFactors),
            ];
        }

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

        return $scored;
    }

    protected function calculateCandidateScore(array $candidate, array $contextualFactors): float
    {
        $matchingFactors = $this->getMatchingFactors($candidate, $contextualFactors);
        $totalFactors = max(count($contextualFactors), 1);

        return count($matchingFactors) / $totalFactors;
    }

    protected function getMatchingFactors(array $candidate, array $contextualFactors): array
    {
        $candidateTags = $candidate['tags'] ?? [];
        $candidateStyle = strtolower($candidate['style'] ?? '');
        $candidateDescription = strtolower($candidate['description'] ?? '');

        $matching = [];

        foreach ($contextualFactors as $factor) {
            $factorLower = strtolower($factor);

            if (in_array($factor, $candidateTags)) {
                $matching[] = $factor;
                continue;
            }

            if (str_contains($candidateStyle, $factorLower)) {
                $matching[] = $factor;
                continue;
            }

            if (str_contains($candidateDescription, $factorLower)) {
                $matching[] = $factor;
            }
        }

        return $matching;
    }

    protected function selectTopRecommendations(array $scoredCandidates, array $context): array
    {
        $limit = $context['limit'] ?? 5;
        $minimumScore = $context['minimum_score'] ?? 0.3;

        $filtered = array_filter($scoredCandidates, fn($c) => $c['score'] >= $minimumScore);

        return array_slice($filtered, 0, $limit);
    }

    protected function calculateContextConfidence(array $context): float
    {
        $providedContextCount = count(array_filter($context));
        $totalContextTypes = count($this->contextWeights);

        $contextCoverage = $providedContextCount / $totalContextTypes;

        return min(0.95, 0.5 + ($contextCoverage * 0.45));
    }

    protected function getDefaultCandidates(): array
    {
        return [
            [
                'id' => 'CTX001',
                'name' => 'Minimal Wool Coat',
                'style' => 'minimal elegant',
                'tags' => ['warm', 'layered', 'elegant', 'dark', 'professional'],
                'description' => 'Perfect for office and formal occasions',
            ],
            [
                'id' => 'CTX002',
                'name' => 'Techwear Jacket',
                'style' => 'techwear functional',
                'tags' => ['practical', 'dark', 'versatile', 'waterproof'],
                'description' => 'Functional jacket for city living',
            ],
            [
                'id' => 'CTX003',
                'name' => 'Summer Linen Shirt',
                'style' => 'casual light',
                'tags' => ['lightweight', 'breathable', 'bright', 'casual'],
                'description' => 'Perfect for hot summer days',
            ],
            [
                'id' => 'CTX004',
                'name' => 'Evening Silk Dress',
                'style' => 'elegant evening',
                'tags' => ['elegant', 'sophisticated', 'dark', 'statement'],
                'description' => 'Stunning for evening occasions',
            ],
            [
                'id' => 'CTX005',
                'name' => 'Weekend Hoodie',
                'style' => 'casual relaxed',
                'tags' => ['comfortable', 'casual', 'relaxed', 'soft'],
                'description' => 'Perfect for relaxed weekends',
            ],
        ];
    }

    public function explainContext(array $context): array
    {
        $analysis = $this->analyzeContext($context);
        $factors = $this->extractContextualFactors($analysis);

        return [
            'context_analysis' => $analysis,
            'contextual_factors' => $factors,
            'context_weights' => $this->contextWeights,
        ];
    }

    public function getAvailableContextFactors(): array
    {
        return array_keys($this->contextFactors);
    }

    public function toArray(): array
    {
        return [
            'context_factors_count' => count($this->contextFactors),
            'context_factors' => $this->contextFactors,
            'context_weights' => $this->contextWeights,
        ];
    }
}
