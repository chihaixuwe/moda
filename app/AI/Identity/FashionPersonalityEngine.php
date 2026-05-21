<?php

namespace App\AI\Identity;

class FashionPersonalityEngine
{
    public const TRAIT_OPENNESS = 'openness';
    public const TRAIT_CONSCIENTIOUSNESS = 'conscientiousness';
    public const TRAIT_EXTRAVERSION = 'extraversion';
    public const TRAIT_AGREEABLENESS = 'agreeableness';
    public const TRAIT_NEUROTICISM = 'neuroticism';

    public const EXPRESSION_EXPERIMENTAL = 'experimental';
    public const EXPRESSION_CLASSIC = 'classic';
    public const EXPRESSION_BOLD = 'bold';
    public const EXPRESSION_SUBTLE = 'subtle';
    public const EXPRESSION_PRACTICAL = 'practical';
    public const EXPRESSION_LUXURIOUS = 'luxurious';

    private $userId;
    private $personalityData = [];
    private $styleGenome;

    public function __construct(string $userId, StyleGenome $styleGenome = null)
    {
        $this->userId = $userId;
        $this->styleGenome = $styleGenome ?? new StyleGenome($userId);
        $this->personalityData = $this->initializePersonality();
    }

    private function initializePersonality(): array
    {
        return [
            'big_five' => [
                self::TRAIT_OPENNESS => 0.5,
                self::TRAIT_CONSCIENTIOUSNESS => 0.5,
                self::TRAIT_EXTRAVERSION => 0.5,
                self::TRAIT_AGREEABLENESS => 0.5,
                self::TRAIT_NEUROTICISM => 0.5,
            ],
            'fashion_expressions' => [
                self::EXPRESSION_EXPERIMENTAL => 0.5,
                self::EXPRESSION_CLASSIC => 0.5,
                self::EXPRESSION_BOLD => 0.5,
                self::EXPRESSION_SUBTLE => 0.5,
                self::EXPRESSION_PRACTICAL => 0.5,
                self::EXPRESSION_LUXURIOUS => 0.5,
            ],
            'style_values' => [],
            'self_concept' => [],
            'social_signaling' => [],
            'emotional_needs' => [],
            'confidence_level' => 0.5,
            'risk_tolerance' => 0.5,
            'brand_alignment' => [],
            'influences' => [],
            'personality_evolution' => [],
            'created_at' => time(),
            'updated_at' => time()
        ];
    }

    public function getPersonality(): array
    {
        return $this->personalityData;
    }

    public function updateBigFiveTrait(string $trait, float $value, float $learningRate = 0.1): bool
    {
        if (!isset($this->personalityData['big_five'][$trait])) {
            return false;
        }

        $oldValue = $this->personalityData['big_five'][$trait];
        $newValue = $oldValue + ($value - $oldValue) * $learningRate;
        $newValue = max(0, min(1, $newValue));

        $this->personalityData['big_five'][$trait] = $newValue;

        $this->recordEvolution('big_five', $trait, $oldValue, $newValue);
        $this->syncExpressionsFromPersonality();

        $this->personalityData['updated_at'] = time();
        return true;
    }

    public function updateFashionExpression(string $expression, float $value, float $learningRate = 0.1): bool
    {
        if (!isset($this->personalityData['fashion_expressions'][$expression])) {
            return false;
        }

        $oldValue = $this->personalityData['fashion_expressions'][$expression];
        $newValue = $oldValue + ($value - $oldValue) * $learningRate;
        $newValue = max(0, min(1, $newValue));

        $this->personalityData['fashion_expressions'][$expression] = $newValue;

        $this->recordEvolution('fashion_expression', $expression, $oldValue, $newValue);
        $this->syncPersonalityFromExpressions();

        $this->personalityData['updated_at'] = time();
        return true;
    }

    private function syncExpressionsFromPersonality(): void
    {
        $bigFive = $this->personalityData['big_five'];

        $mappings = [
            self::EXPRESSION_EXPERIMENTAL => [self::TRAIT_OPENNESS => 0.8, self::TRAIT_CONSCIENTIOUSNESS => -0.3],
            self::EXPRESSION_CLASSIC => [self::TRAIT_CONSCIENTIOUSNESS => 0.7, self::TRAIT_OPENNESS => -0.2],
            self::EXPRESSION_BOLD => [self::TRAIT_EXTRAVERSION => 0.7, self::TRAIT_NEUROTICISM => -0.3],
            self::EXPRESSION_SUBTLE => [self::TRAIT_AGREEABLENESS => 0.6, self::TRAIT_EXTRAVERSION => -0.3],
            self::EXPRESSION_PRACTICAL => [self::TRAIT_CONSCIENTIOUSNESS => 0.8],
            self::EXPRESSION_LUXURIOUS => [self::TRAIT_EXTRAVERSION => 0.5, self::TRAIT_AGREEABLENESS => 0.3],
        ];

        foreach ($mappings as $expression => $traitWeights) {
            $score = 0.5;
            foreach ($traitWeights as $trait => $weight) {
                $traitValue = $bigFive[$trait] ?? 0.5;
                $score += ($traitValue - 0.5) * $weight;
            }
            $this->personalityData['fashion_expressions'][$expression] = max(0, min(1, $score));
        }
    }

    private function syncPersonalityFromExpressions(): void
    {
        $expressions = $this->personalityData['fashion_expressions'];

        $reverseMappings = [
            self::TRAIT_OPENNESS => [self::EXPRESSION_EXPERIMENTAL => 0.8, self::EXPRESSION_CLASSIC => -0.3],
            self::TRAIT_CONSCIENTIOUSNESS => [self::EXPRESSION_CLASSIC => 0.7, self::EXPRESSION_PRACTICAL => 0.6, self::EXPRESSION_EXPERIMENTAL => -0.3],
            self::TRAIT_EXTRAVERSION => [self::EXPRESSION_BOLD => 0.8, self::EXPRESSION_LUXURIOUS => 0.5, self::EXPRESSION_SUBTLE => -0.4],
            self::TRAIT_AGREEABLENESS => [self::EXPRESSION_SUBTLE => 0.7, self::EXPRESSION_LUXURIOUS => 0.3, self::EXPRESSION_BOLD => -0.2],
            self::TRAIT_NEUROTICISM => [self::EXPRESSION_SUBTLE => 0.4, self::EXPRESSION_BOLD => -0.3],
        ];

        foreach ($reverseMappings as $trait => $exprWeights) {
            $score = 0.5;
            foreach ($exprWeights as $expr => $weight) {
                $exprValue = $expressions[$expr] ?? 0.5;
                $score += ($exprValue - 0.5) * $weight;
            }
            $this->personalityData['big_five'][$trait] = max(0, min(1, $score));
        }
    }

    public function addStyleValue(string $value, float $importance = 0.8): void
    {
        $this->personalityData['style_values'][$value] = [
            'importance' => $importance,
            'added_at' => time(),
            'reinforcement_count' => 1
        ];
        $this->personalityData['updated_at'] = time();
    }

    public function reinforceStyleValue(string $value, float $boost = 0.1): void
    {
        if (!isset($this->personalityData['style_values'][$value])) {
            return;
        }

        $this->personalityData['style_values'][$value]['importance'] = min(
            1,
            $this->personalityData['style_values'][$value]['importance'] + $boost
        );
        $this->personalityData['style_values'][$value]['reinforcement_count']++;
        $this->personalityData['updated_at'] = time();
    }

    public function updateSelfConcept(array $attributes): void
    {
        foreach ($attributes as $key => $value) {
            $oldValue = $this->personalityData['self_concept'][$key] ?? null;
            $this->personalityData['self_concept'][$key] = [
                'value' => $value,
                'confidence' => 0.7,
                'updated_at' => time()
            ];

            if ($oldValue !== null) {
                $this->recordEvolution('self_concept', $key, $oldValue['value'] ?? null, $value);
            }
        }
        $this->personalityData['updated_at'] = time();
    }

    public function updateSocialSignaling(array $signals): void
    {
        foreach ($signals as $signal => $value) {
            $oldValue = $this->personalityData['social_signaling'][$signal] ?? null;
            $this->personalityData['social_signaling'][$signal] = [
                'value' => $value,
                'intensity' => 0.5,
                'updated_at' => time()
            ];

            if ($oldValue !== null) {
                $this->recordEvolution('social_signaling', $signal, $oldValue['value'] ?? null, $value);
            }
        }
        $this->personalityData['updated_at'] = time();
    }

    public function updateEmotionalNeeds(array $needs): void
    {
        foreach ($needs as $need => $value) {
            $oldValue = $this->personalityData['emotional_needs'][$need] ?? null;
            $this->personalityData['emotional_needs'][$need] = [
                'value' => $value,
                'priority' => 0.5,
                'updated_at' => time()
            ];

            if ($oldValue !== null) {
                $this->recordEvolution('emotional_needs', $need, $oldValue['value'] ?? null, $value);
            }
        }
        $this->personalityData['updated_at'] = time();
    }

    public function updateConfidence(float $value, float $learningRate = 0.15): void
    {
        $oldValue = $this->personalityData['confidence_level'];
        $this->personalityData['confidence_level'] = max(0, min(1, 
            $oldValue + ($value - $oldValue) * $learningRate
        ));
        $this->recordEvolution('confidence', 'level', $oldValue, $this->personalityData['confidence_level']);
        $this->personalityData['updated_at'] = time();
    }

    public function updateRiskTolerance(float $value, float $learningRate = 0.15): void
    {
        $oldValue = $this->personalityData['risk_tolerance'];
        $this->personalityData['risk_tolerance'] = max(0, min(1,
            $oldValue + ($value - $oldValue) * $learningRate
        ));
        $this->recordEvolution('risk_tolerance', 'level', $oldValue, $this->personalityData['risk_tolerance']);
        $this->personalityData['updated_at'] = time();
    }

    public function addBrandAlignment(string $brandId, float $alignment, array $brandTraits = []): void
    {
        $this->personalityData['brand_alignment'][$brandId] = [
            'alignment_score' => $alignment,
            'brand_traits' => $brandTraits,
            'interaction_count' => 1,
            'added_at' => time(),
            'last_interaction' => time()
        ];
        $this->personalityData['updated_at'] = time();
    }

    public function updateBrandInteraction(string $brandId, float $sentiment): void
    {
        if (!isset($this->personalityData['brand_alignment'][$brandId])) {
            return;
        }

        $brand = &$this->personalityData['brand_alignment'][$brandId];
        $oldAlignment = $brand['alignment_score'];
        
        $brand['alignment_score'] = max(0, min(1,
            $oldAlignment + ($sentiment - 0.5) * 0.1
        ));
        $brand['interaction_count']++;
        $brand['last_interaction'] = time();

        $this->recordEvolution('brand_alignment', $brandId, $oldAlignment, $brand['alignment_score']);
        $this->personalityData['updated_at'] = time();
    }

    public function addInfluence(string $type, string $source, float $strength = 0.5): void
    {
        $this->personalityData['influences'][] = [
            'type' => $type,
            'source' => $source,
            'strength' => $strength,
            'added_at' => time()
        ];
        $this->personalityData['updated_at'] = time();
    }

    private function recordEvolution(string $category, string $attribute, $oldValue, $newValue): void
    {
        $this->personalityData['personality_evolution'][] = [
            'category' => $category,
            'attribute' => $attribute,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'timestamp' => time()
        ];

        if (count($this->personalityData['personality_evolution']) > 1000) {
            array_shift($this->personalityData['personality_evolution']);
        }
    }

    public function getPersonalitySummary(): array
    {
        $bigFive = $this->personalityData['big_five'];
        $expressions = $this->personalityData['fashion_expressions'];

        return [
            'user_id' => $this->userId,
            'dominant_traits' => $this->getDominantTraits($bigFive),
            'fashion_style' => $this->getFashionStyleSummary($expressions),
            'style_values' => array_slice($this->personalityData['style_values'], 0, 5),
            'confidence' => $this->personalityData['confidence_level'],
            'risk_tolerance' => $this->personalityData['risk_tolerance'],
            'top_brands' => $this->getTopBrands(5),
            'personality_archetype' => $this->determinePersonalityArchetype()
        ];
    }

    private function getDominantTraits(array $bigFive): array
    {
        $traits = [];
        foreach ($bigFive as $trait => $value) {
            if ($value > 0.7 || $value < 0.3) {
                $traits[] = [
                    'trait' => $trait,
                    'value' => $value,
                    'direction' => $value > 0.7 ? 'high' : 'low'
                ];
            }
        }
        return $traits;
    }

    private function getFashionStyleSummary(array $expressions): array
    {
        arsort($expressions);
        $topExpressions = array_slice($expressions, 0, 3, true);
        
        return [
            'primary' => array_key_first($topExpressions),
            'top_expressions' => $topExpressions,
            'style_profile' => $expressions
        ];
    }

    private function getTopBrands(int $limit): array
    {
        $brands = $this->personalityData['brand_alignment'];
        uasort($brands, function($a, $b) {
            return $b['alignment_score'] <=> $a['alignment_score'];
        });
        return array_slice($brands, 0, $limit);
    }

    private function determinePersonalityArchetype(): ?string
    {
        $bigFive = $this->personalityData['big_five'];
        
        $archetypes = [
            'The Innovator' => ['openness' => 0.8, 'extraversion' => 0.6, 'conscientiousness' => 0.5],
            'The Classic' => ['conscientiousness' => 0.8, 'agreeableness' => 0.6, 'openness' => 0.4],
            'The Trendsetter' => ['extraversion' => 0.8, 'openness' => 0.7, 'neuroticism' => 0.3],
            'The Minimalist' => ['conscientiousness' => 0.7, 'openness' => 0.5, 'agreeableness' => 0.6],
            'The Luxurious' => ['extraversion' => 0.7, 'agreeableness' => 0.6, 'conscientiousness' => 0.5],
            'The Practical' => ['conscientiousness' => 0.8, 'agreeableness' => 0.5, 'extraversion' => 0.4],
            'The Artist' => ['openness' => 0.9, 'neuroticism' => 0.6, 'extraversion' => 0.5],
        ];

        $bestMatch = null;
        $bestScore = 0;

        foreach ($archetypes as $archetype => $criteria) {
            $score = 0;
            $count = 0;

            foreach ($criteria as $trait => $targetValue) {
                if (isset($bigFive[$trait])) {
                    $distance = abs($bigFive[$trait] - $targetValue);
                    $score += (1 - $distance);
                    $count++;
                }
            }

            if ($count > 0) {
                $avgScore = $score / $count;
                if ($avgScore > $bestScore) {
                    $bestScore = $avgScore;
                    $bestMatch = $archetype;
                }
            }
        }

        return $bestScore > 0.6 ? $bestMatch : null;
    }

    public function applyBehavioralFeedback(array $feedback): void
    {
        if (isset($feedback['purchase'])) {
            $this->processPurchaseFeedback($feedback['purchase']);
        }
        if (isset($feedback['browsing'])) {
            $this->processBrowsingFeedback($feedback['browsing']);
        }
        if (isset($feedback['interaction'])) {
            $this->processInteractionFeedback($feedback['interaction']);
        }
    }

    private function processPurchaseFeedback(array $purchase): void
    {
        if (isset($purchase['item_features'])) {
            $this->styleGenome->updateGene(StyleGenome::CHROMOSOME_COLOR, 'warmth', 0.6);
        }
        
        if (isset($purchase['brand_id'])) {
            $this->updateBrandInteraction($purchase['brand_id'], 0.9);
        }

        $this->updateConfidence(0.8);
    }

    private function processBrowsingFeedback(array $browsing): void
    {
        if (isset($browsing['view_duration'])) {
            $duration = $browsing['view_duration'];
            if ($duration > 30) {
                $this->updateFashionExpression(self::EXPRESSION_EXPERIMENTAL, 0.7);
            }
        }
        
        if (isset($browsing['click_through'])) {
            $this->updateBigFiveTrait(self::TRAIT_OPENNESS, 0.6);
        }
    }

    private function processInteractionFeedback(array $interaction): void
    {
        if (isset($interaction['likes'])) {
            $this->updateFashionExpression(self::EXPRESSION_BOLD, 0.6);
        }
        if (isset($interaction['saves'])) {
            $this->updateBigFiveTrait(self::TRAIT_CONSCIENTIOUSNESS, 0.7);
        }
        if (isset($interaction['shares'])) {
            $this->updateBigFiveTrait(self::TRAIT_EXTRAVERSION, 0.7);
        }
    }

    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'personality' => $this->personalityData,
            'summary' => $this->getPersonalitySummary()
        ];
    }
}
