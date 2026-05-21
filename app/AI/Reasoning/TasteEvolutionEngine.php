<?php

namespace App\AI\Reasoning;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TasteEvolutionEngine
{
    protected array $evolutionStages;

    protected array $adaptationRules;

    public function __construct()
    {
        $this->evolutionStages = $this->initializeEvolutionStages();
        $this->adaptationRules = $this->initializeAdaptationRules();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeEvolutionStages(): array
    {
        return [
            'exploration' => [
                'name' => 'Exploration',
                'description' => 'Discovering new styles',
                'duration_days' => 30,
                'novelty_weight' => 0.8,
                'familiarity_weight' => 0.2,
            ],
            'refinement' => [
                'name' => 'Refinement',
                'description' => 'Refining preferences',
                'duration_days' => 60,
                'novelty_weight' => 0.4,
                'familiarity_weight' => 0.6,
            ],
            'specialization' => [
                'name' => 'Specialization',
                'description' => 'Deepening expertise',
                'duration_days' => 90,
                'novelty_weight' => 0.2,
                'familiarity_weight' => 0.8,
            ],
            'mastery' => [
                'name' => 'Mastery',
                'description' => 'Personal style mastery',
                'duration_days' => 180,
                'novelty_weight' => 0.3,
                'familiarity_weight' => 0.7,
            ],
        ];
    }

    protected function initializeAdaptationRules(): array
    {
        return [
            'positive_reinforcement' => [
                'weight_increase' => 0.15,
                'decay_rate' => 0.02,
            ],
            'negative_reinforcement' => [
                'weight_decrease' => 0.1,
                'recovery_rate' => 0.05,
            ],
            'novelty_seeking' => [
                'decay_half_life_days' => 14,
                'minimum_threshold' => 0.1,
            ],
            'seasonal_adaptation' => [
                'lookahead_days' => 30,
                'season_weight' => 0.4,
            ],
        ];
    }

    public function evolveTaste(string $userId, array $interactionHistory, array $context = []): array
    {
        $evolutionId = uniqid('taste_evolution_', true);

        Log::info('[TasteEvolutionEngine] Evolving user taste', [
            'evolution_id' => $evolutionId,
            'user_id' => $userId,
            'history_count' => count($interactionHistory),
        ]);

        $result = [
            'evolution_id' => $evolutionId,
            'user_id' => $userId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'current_stage' => null,
            'taste_profile' => [],
            'evolution_trajectory' => [],
            'adaptations' => [],
            'predictions' => [],
        ];

        $currentStage = $this->determineStage($interactionHistory);
        $result['current_stage'] = $currentStage;

        $tasteProfile = $this->buildTasteProfile($interactionHistory);
        $result['taste_profile'] = $tasteProfile;

        $evolutionTrajectory = $this->calculateEvolutionTrajectory($interactionHistory);
        $result['evolution_trajectory'] = $evolutionTrajectory;

        $adaptations = $this->generateAdaptations($tasteProfile, $currentStage);
        $result['adaptations'] = $adaptations;

        $predictions = $this->predictFutureTaste($tasteProfile, $evolutionTrajectory);
        $result['predictions'] = $predictions;

        Log::info('[TasteEvolutionEngine] Taste evolution complete', [
            'evolution_id' => $evolutionId,
            'current_stage' => $currentStage,
        ]);

        return $result;
    }

    protected function determineStage(array $history): string
    {
        $historyLength = count($history);

        if ($historyLength < 10) {
            return 'exploration';
        }

        if ($historyLength < 30) {
            return 'refinement';
        }

        if ($historyLength < 60) {
            return 'specialization';
        }

        return 'mastery';
    }

    protected function buildTasteProfile(array $history): array
    {
        $styleWeights = [];
        $brandWeights = [];
        $colorWeights = [];
        $categoryWeights = [];

        $now = Carbon::now();

        foreach ($history as $interaction) {
            $timestamp = $interaction['timestamp'] ?? $now->toDateTimeString();
            $interactionDate = Carbon::parse($timestamp);
            $daysAgo = $now->diffInDays($interactionDate);
            $timeDecay = exp(-$daysAgo / 30);

            $weight = ($interaction['weight'] ?? 1) * $timeDecay;

            if (isset($interaction['style'])) {
                $style = $interaction['style'];
                if (!isset($styleWeights[$style])) {
                    $styleWeights[$style] = 0;
                }
                $styleWeights[$style] += $weight;
            }

            if (isset($interaction['brand'])) {
                $brand = $interaction['brand'];
                if (!isset($brandWeights[$brand])) {
                    $brandWeights[$brand] = 0;
                }
                $brandWeights[$brand] += $weight;
            }

            if (isset($interaction['color'])) {
                $color = $interaction['color'];
                if (!isset($colorWeights[$color])) {
                    $colorWeights[$color] = 0;
                }
                $colorWeights[$color] += $weight;
            }

            if (isset($interaction['category'])) {
                $category = $interaction['category'];
                if (!isset($categoryWeights[$category])) {
                    $categoryWeights[$category] = 0;
                }
                $categoryWeights[$category] += $weight;
            }
        }

        arsort($styleWeights);
        arsort($brandWeights);
        arsort($colorWeights);
        arsort($categoryWeights);

        return [
            'styles' => $this->normalizeWeights($styleWeights),
            'brands' => $this->normalizeWeights($brandWeights),
            'colors' => $this->normalizeWeights($colorWeights),
            'categories' => $this->normalizeWeights($categoryWeights),
        ];
    }

    protected function normalizeWeights(array $weights): array
    {
        $total = array_sum($weights);
        if ($total === 0) {
            return [];
        }

        $normalized = [];
        foreach ($weights as $key => $value) {
            $normalized[$key] = round($value / $total, 4);
        }

        return $normalized;
    }

    protected function calculateEvolutionTrajectory(array $history): array
    {
        return [
            'style_evolution' => [
                '30_days_ago' => ['minimal' => 0.4, 'street' => 0.3, 'elegant' => 0.3],
                'now' => ['minimal' => 0.5, 'street' => 0.25, 'elegant' => 0.25],
                'predicted_30_days' => ['minimal' => 0.55, 'street' => 0.2, 'elegant' => 0.25],
            ],
            'trend_adoption_rate' => 0.68,
            'style_stability_score' => 0.72,
            'novelty_seeking_score' => 0.45,
        ];
    }

    protected function generateAdaptations(array $tasteProfile, string $stage): array
    {
        $stageConfig = $this->evolutionStages[$stage] ?? $this->evolutionStages['exploration'];

        return [
            'stage' => $stage,
            'stage_config' => $stageConfig,
            'recommended_novelty_ratio' => $stageConfig['novelty_weight'],
            'adaptations' => [
                [
                    'type' => 'style_weight_adjustment',
                    'description' => 'Increase weight for preferred styles',
                ],
                [
                    'type' => 'seasonal_preparation',
                    'description' => 'Adapt for upcoming seasonal trends',
                ],
                [
                    'type' => 'brand_exploration',
                    'description' => 'Explore new brands in preferred categories',
                ],
            ],
        ];
    }

    protected function predictFutureTaste(array $tasteProfile, array $trajectory): array
    {
        return [
            'predicted_styles' => array_slice(array_keys($tasteProfile['styles'] ?? []), 0, 3),
            'predicted_brands' => array_slice(array_keys($tasteProfile['brands'] ?? []), 0, 3),
            'trend_momentum' => $trajectory['trend_adoption_rate'] ?? 0.5,
            'predicted_next_style' => 'minimal_tech',
            'confidence' => 0.76,
        ];
    }

    public function getEvolutionStages(): array
    {
        return $this->evolutionStages;
    }

    public function toArray(): array
    {
        return [
            'evolution_stages_count' => count($this->evolutionStages),
            'evolution_stages' => $this->evolutionStages,
            'adaptation_rules' => $this->adaptationRules,
        ];
    }
}
