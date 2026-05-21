<?php

namespace App\AI\Identity;

class StyleGenome
{
    public const CHROMOSOME_COLOR = 'color';
    public const CHROMOSOME_SHAPE = 'shape';
    public const CHROMOSOME_TEXTURE = 'texture';
    public const CHROMOSOME_MATERIAL = 'material';
    public const CHROMOSOME_PATTERN = 'pattern';
    public const CHROMOSOME_SILHOUETTE = 'silhouette';
    public const CHROMOSOME_DETAIL = 'detail';
    public const CHROMOSOME_PROPORTION = 'proportion';

    private $genomeData = [];
    private $userId;

    public function __construct(string $userId)
    {
        $this->userId = $userId;
        $this->genomeData = $this->initializeGenome();
    }

    private function initializeGenome(): array
    {
        return [
            'chromosomes' => [
                self::CHROMOSOME_COLOR => $this->createColorChromosome(),
                self::CHROMOSOME_SHAPE => $this->createShapeChromosome(),
                self::CHROMOSOME_TEXTURE => $this->createTextureChromosome(),
                self::CHROMOSOME_MATERIAL => $this->createMaterialChromosome(),
                self::CHROMOSOME_PATTERN => $this->createPatternChromosome(),
                self::CHROMOSOME_SILHOUETTE => $this->createSilhouetteChromosome(),
                self::CHROMOSOME_DETAIL => $this->createDetailChromosome(),
                self::CHROMOSOME_PROPORTION => $this->createProportionChromosome(),
            ],
            'expression_profile' => [],
            'mutation_history' => [],
            'created_at' => time(),
            'updated_at' => time()
        ];
    }

    private function createColorChromosome(): array
    {
        return [
            'genes' => [
                'warmth' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.3],
                'saturation' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.25],
                'brightness' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.25],
                'contrast' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.2],
            ],
            'preferred_colors' => [],
            'avoid_colors' => []
        ];
    }

    private function createShapeChromosome(): array
    {
        return [
            'genes' => [
                'angularity' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.3],
                'symmetry' => ['value' => 0.7, 'range' => [0, 1], 'weight' => 0.25],
                'complexity' => ['value' => 0.4, 'range' => [0, 1], 'weight' => 0.25],
                'scale' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.2],
            ],
            'preferred_shapes' => [],
            'avoid_shapes' => []
        ];
    }

    private function createTextureChromosome(): array
    {
        return [
            'genes' => [
                'smoothness' => ['value' => 0.6, 'range' => [0, 1], 'weight' => 0.3],
                'softness' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.25],
                'structure' => ['value' => 0.4, 'range' => [0, 1], 'weight' => 0.25],
                'thickness' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.2],
            ],
            'preferred_textures' => [],
            'avoid_textures' => []
        ];
    }

    private function createMaterialChromosome(): array
    {
        return [
            'genes' => [
                'naturalness' => ['value' => 0.7, 'range' => [0, 1], 'weight' => 0.3],
                'luxury' => ['value' => 0.4, 'range' => [0, 1], 'weight' => 0.25],
                'practicality' => ['value' => 0.6, 'range' => [0, 1], 'weight' => 0.25],
                'sustainability' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.2],
            ],
            'preferred_materials' => [],
            'avoid_materials' => []
        ];
    }

    private function createPatternChromosome(): array
    {
        return [
            'genes' => [
                'frequency' => ['value' => 0.3, 'range' => [0, 1], 'weight' => 0.3],
                'regularity' => ['value' => 0.6, 'range' => [0, 1], 'weight' => 0.25],
                'boldness' => ['value' => 0.4, 'range' => [0, 1], 'weight' => 0.25],
                'theme' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.2],
            ],
            'preferred_patterns' => [],
            'avoid_patterns' => []
        ];
    }

    private function createSilhouetteChromosome(): array
    {
        return [
            'genes' => [
                'fit' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.3],
                'flow' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.25],
                'structure' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.25],
                'volume' => ['value' => 0.4, 'range' => [0, 1], 'weight' => 0.2],
            ],
            'preferred_silhouettes' => [],
            'avoid_silhouettes' => []
        ];
    }

    private function createDetailChromosome(): array
    {
        return [
            'genes' => [
                'ornateness' => ['value' => 0.3, 'range' => [0, 1], 'weight' => 0.3],
                'craftsmanship' => ['value' => 0.6, 'range' => [0, 1], 'weight' => 0.25],
                'uniqueness' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.25],
                'functionality' => ['value' => 0.7, 'range' => [0, 1], 'weight' => 0.2],
            ],
            'preferred_details' => [],
            'avoid_details' => []
        ];
    }

    private function createProportionChromosome(): array
    {
        return [
            'genes' => [
                'balance' => ['value' => 0.6, 'range' => [0, 1], 'weight' => 0.3],
                'harmony' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.25],
                'emphasis' => ['value' => 0.4, 'range' => [0, 1], 'weight' => 0.25],
                'rhythm' => ['value' => 0.5, 'range' => [0, 1], 'weight' => 0.2],
            ],
            'preferred_proportions' => [],
            'avoid_proportions' => []
        ];
    }

    public function getGenome(): array
    {
        return $this->genomeData;
    }

    public function getChromosome(string $chromosomeName): ?array
    {
        return $this->genomeData['chromosomes'][$chromosomeName] ?? null;
    }

    public function getGene(string $chromosomeName, string $geneName): ?array
    {
        $chromosome = $this->getChromosome($chromosomeName);
        return $chromosome['genes'][$geneName] ?? null;
    }

    public function updateGene(string $chromosomeName, string $geneName, float $value, float $learningRate = 0.1): bool
    {
        if (!isset($this->genomeData['chromosomes'][$chromosomeName]['genes'][$geneName])) {
            return false;
        }

        $gene = &$this->genomeData['chromosomes'][$chromosomeName]['genes'][$geneName];
        $oldValue = $gene['value'];
        
        $newValue = $oldValue + ($value - $oldValue) * $learningRate;
        $newValue = max($gene['range'][0], min($gene['range'][1], $newValue));
        
        $gene['value'] = $newValue;

        $this->genomeData['mutation_history'][] = [
            'chromosome' => $chromosomeName,
            'gene' => $geneName,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'timestamp' => time()
        ];

        $this->genomeData['updated_at'] = time();
        return true;
    }

    public function addPreferredItem(string $chromosomeName, string $item, float $strength = 0.8): void
    {
        if (!isset($this->genomeData['chromosomes'][$chromosomeName])) {
            return;
        }

        $key = 'preferred_' . $this->getItemCategory($chromosomeName);
        if (!isset($this->genomeData['chromosomes'][$chromosomeName][$key])) {
            return;
        }

        $this->genomeData['chromosomes'][$chromosomeName][$key][$item] = [
            'strength' => $strength,
            'added_at' => time(),
            'occurrences' => 1
        ];

        $this->genomeData['updated_at'] = time();
    }

    public function addAvoidItem(string $chromosomeName, string $item, float $strength = 0.8): void
    {
        if (!isset($this->genomeData['chromosomes'][$chromosomeName])) {
            return;
        }

        $key = 'avoid_' . $this->getItemCategory($chromosomeName);
        if (!isset($this->genomeData['chromosomes'][$chromosomeName][$key])) {
            return;
        }

        $this->genomeData['chromosomes'][$chromosomeName][$key][$item] = [
            'strength' => $strength,
            'added_at' => time(),
            'occurrences' => 1
        ];

        $this->genomeData['updated_at'] = time();
    }

    private function getItemCategory(string $chromosomeName): string
    {
        $categories = [
            self::CHROMOSOME_COLOR => 'colors',
            self::CHROMOSOME_SHAPE => 'shapes',
            self::CHROMOSOME_TEXTURE => 'textures',
            self::CHROMOSOME_MATERIAL => 'materials',
            self::CHROMOSOME_PATTERN => 'patterns',
            self::CHROMOSOME_SILHOUETTE => 'silhouettes',
            self::CHROMOSOME_DETAIL => 'details',
            self::CHROMOSOME_PROPORTION => 'proportions',
        ];
        return $categories[$chromosomeName] ?? 'items';
    }

    public function calculateCompatibility(array $itemFeatures): float
    {
        $totalScore = 0;
        $totalWeight = 0;

        foreach ($itemFeatures as $chromosomeName => $features) {
            $chromosome = $this->getChromosome($chromosomeName);
            if (!$chromosome) continue;

            foreach ($features as $geneName => $value) {
                $gene = $this->getGene($chromosomeName, $geneName);
                if (!$gene) continue;

                $distance = abs($value - $gene['value']);
                $compatibility = 1 - $distance;
                
                $totalScore += $compatibility * $gene['weight'];
                $totalWeight += $gene['weight'];
            }
        }

        return $totalWeight > 0 ? $totalScore / $totalWeight : 0;
    }

    public function getExpressionProfile(): array
    {
        if (empty($this->genomeData['expression_profile'])) {
            $this->updateExpressionProfile();
        }
        return $this->genomeData['expression_profile'];
    }

    private function updateExpressionProfile(): void
    {
        $profile = [
            'style_dimensions' => [],
            'dominant_traits' => [],
            'style_archetype' => null
        ];

        $dimensions = [
            'minimalist_vs_ornate' => $this->calculateDimensionScore([
                [self::CHROMOSOME_PATTERN, 'frequency'],
                [self::CHROMOSOME_DETAIL, 'ornateness'],
                [self::CHROMOSOME_SHAPE, 'complexity']
            ]),
            'classic_vs_avantgarde' => $this->calculateDimensionScore([
                [self::CHROMOSOME_SHAPE, 'angularity'],
                [self::CHROMOSOME_SILHOUETTE, 'structure'],
                [self::CHROMOSOME_DETAIL, 'uniqueness']
            ]),
            'casual_vs_formal' => $this->calculateDimensionScore([
                [self::CHROMOSOME_MATERIAL, 'luxury'],
                [self::CHROMOSOME_SILHOUETTE, 'fit'],
                [self::CHROMOSOME_TEXTURE, 'smoothness']
            ]),
            'bold_vs_subtle' => $this->calculateDimensionScore([
                [self::CHROMOSOME_COLOR, 'saturation'],
                [self::CHROMOSOME_PATTERN, 'boldness'],
                [self::CHROMOSOME_SHAPE, 'scale']
            ]),
        ];

        $profile['style_dimensions'] = $dimensions;
        $profile['dominant_traits'] = $this->extractDominantTraits();
        $profile['style_archetype'] = $this->determineStyleArchetype($dimensions);

        $this->genomeData['expression_profile'] = $profile;
    }

    private function calculateDimensionScore(array $geneSpecs): float
    {
        $total = 0;
        $count = 0;

        foreach ($geneSpecs as [$chromosome, $gene]) {
            $geneData = $this->getGene($chromosome, $gene);
            if ($geneData) {
                $total += $geneData['value'];
                $count++;
            }
        }

        return $count > 0 ? $total / $count : 0.5;
    }

    private function extractDominantTraits(): array
    {
        $traits = [];

        foreach ($this->genomeData['chromosomes'] as $chromosomeName => $chromosome) {
            foreach ($chromosome['genes'] as $geneName => $gene) {
                if ($gene['value'] > 0.7 || $gene['value'] < 0.3) {
                    $traits[] = [
                        'chromosome' => $chromosomeName,
                        'gene' => $geneName,
                        'value' => $gene['value'],
                        'direction' => $gene['value'] > 0.7 ? 'high' : 'low'
                    ];
                }
            }
        }

        usort($traits, function($a, $b) {
            $aDev = abs($a['value'] - 0.5);
            $bDev = abs($b['value'] - 0.5);
            return $bDev <=> $aDev;
        });

        return array_slice($traits, 0, 10);
    }

    private function determineStyleArchetype(array $dimensions): ?string
    {
        $archetypes = [
            'minimalist' => ['minimalist_vs_ornate' => 0.2, 'classic_vs_avantgarde' => 0.4],
            'classic' => ['classic_vs_avantgarde' => 0.2, 'bold_vs_subtle' => 0.3],
            'romantic' => ['minimalist_vs_ornate' => 0.7, 'bold_vs_subtle' => 0.6],
            'edgy' => ['classic_vs_avantgarde' => 0.8, 'bold_vs_subtle' => 0.7],
            'bohemian' => ['casual_vs_formal' => 0.8, 'minimalist_vs_ornate' => 0.6],
            'elegant' => ['casual_vs_formal' => 0.3, 'bold_vs_subtle' => 0.4],
            'sporty' => ['casual_vs_formal' => 0.9, 'minimalist_vs_ornate' => 0.3],
            'artistic' => ['classic_vs_avantgarde' => 0.9, 'minimalist_vs_ornate' => 0.7],
        ];

        $bestMatch = null;
        $bestScore = 0;

        foreach ($archetypes as $archetype => $criteria) {
            $score = 0;
            $count = 0;

            foreach ($criteria as $dimension => $targetValue) {
                if (isset($dimensions[$dimension])) {
                    $distance = abs($dimensions[$dimension] - $targetValue);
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

    public function crossover(StyleGenome $otherGenome, string $newUserId): StyleGenome
    {
        $child = new StyleGenome($newUserId);

        foreach ($this->genomeData['chromosomes'] as $chromosomeName => $chromosome) {
            foreach ($chromosome['genes'] as $geneName => $gene) {
                $otherGene = $otherGenome->getGene($chromosomeName, $geneName);
                if ($otherGene) {
                    $newValue = ($gene['value'] + $otherGene['value']) / 2;
                    $child->updateGene($chromosomeName, $geneName, $newValue, 1.0);
                }
            }
        }

        return $child;
    }

    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'genome' => $this->genomeData,
            'expression_profile' => $this->getExpressionProfile()
        ];
    }
}
