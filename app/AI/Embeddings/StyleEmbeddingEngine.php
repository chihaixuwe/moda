<?php

namespace App\AI\Embeddings;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class StyleEmbeddingEngine
{
    protected array $styleTaxonomy;

    protected array $styleRelationships;

    public function __construct()
    {
        $this->styleTaxonomy = $this->initializeStyleTaxonomy();
        $this->styleRelationships = $this->initializeStyleRelationships();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeStyleTaxonomy(): array
    {
        return [
            'minimal' => [
                'name' => 'Minimal',
                'category' => 'aesthetic',
                'attributes' => ['clean', 'simple', 'uncluttered', 'neutral', 'sophisticated'],
            ],
            'techwear' => [
                'name' => 'Techwear',
                'category' => 'functional',
                'attributes' => ['technical', 'functional', 'futuristic', 'pockets', 'waterproof'],
            ],
            'streetwear' => [
                'name' => 'Streetwear',
                'category' => 'cultural',
                'attributes' => ['urban', 'casual', 'bold', 'graphic', 'youth'],
            ],
            'elegant' => [
                'name' => 'Elegant',
                'category' => 'aesthetic',
                'attributes' => ['sophisticated', 'refined', 'graceful', 'luxury', 'classic'],
            ],
            'avant_garde' => [
                'name' => 'Avant Garde',
                'category' => 'experimental',
                'attributes' => ['experimental', 'innovative', 'deconstructed', 'artistic', 'bold'],
            ],
            'classic' => [
                'name' => 'Classic',
                'category' => 'traditional',
                'attributes' => ['timeless', 'traditional', 'tailored', 'quality', 'enduring'],
            ],
            'romantic' => [
                'name' => 'Romantic',
                'category' => 'aesthetic',
                'attributes' => ['feminine', 'soft', 'delicate', 'lace', 'flowing'],
            ],
            'punk' => [
                'name' => 'Punk',
                'category' => 'subcultural',
                'attributes' => ['rebellious', 'edgy', 'leather', 'studs', 'distressed'],
            ],
        ];
    }

    protected function initializeStyleRelationships(): array
    {
        return [
            'minimal' => ['elegant' => 0.8, 'classic' => 0.7, 'techwear' => 0.4],
            'techwear' => ['minimal' => 0.4, 'streetwear' => 0.6, 'avant_garde' => 0.7],
            'streetwear' => ['techwear' => 0.6, 'punk' => 0.5, 'minimal' => 0.3],
            'elegant' => ['minimal' => 0.8, 'classic' => 0.9, 'romantic' => 0.6],
            'avant_garde' => ['techwear' => 0.7, 'punk' => 0.5, 'streetwear' => 0.4],
            'classic' => ['elegant' => 0.9, 'minimal' => 0.7, 'romantic' => 0.5],
            'romantic' => ['elegant' => 0.6, 'classic' => 0.5, 'minimal' => 0.3],
            'punk' => ['avant_garde' => 0.5, 'streetwear' => 0.5, 'techwear' => 0.3],
        ];
    }

    public function embedStyle(string $styleName): array
    {
        $embeddingId = uniqid('style_emb_', true);

        Log::info('[StyleEmbeddingEngine] Embedding style', [
            'embedding_id' => $embeddingId,
            'style_name' => $styleName,
        ]);

        $styleData = $this->styleTaxonomy[strtolower($styleName)] ?? null;

        if (!$styleData) {
            return [
                'embedding_id' => $embeddingId,
                'style_name' => $styleName,
                'found' => false,
                'error' => 'Style not found in taxonomy',
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
        }

        $vector = $this->styleToVector($styleData);
        $relatedStyles = $this->getRelatedStyles($styleName);

        return [
            'embedding_id' => $embeddingId,
            'style_name' => $styleName,
            'found' => true,
            'style_data' => $styleData,
            'vector' => $vector,
            'dimension' => count($vector),
            'related_styles' => $relatedStyles,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function embedDescription(string $description): array
    {
        $embeddingId = uniqid('style_desc_emb_', true);

        $styleScores = $this->calculateStyleScores($description);
        $dominantStyle = $this->findDominantStyle($styleScores);
        $vector = $this->styleScoresToVector($styleScores);

        return [
            'embedding_id' => $embeddingId,
            'type' => 'style_description',
            'description' => $description,
            'style_scores' => $styleScores,
            'dominant_style' => $dominantStyle,
            'vector' => $vector,
            'dimension' => count($vector),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function calculateStyleSimilarity(string $style1, string $style2): float
    {
        $s1 = strtolower($style1);
        $s2 = strtolower($style2);

        if ($s1 === $s2) {
            return 1.0;
        }

        $relationships = $this->styleRelationships[$s1] ?? [];
        return $relationships[$s2] ?? 0.0;
    }

    public function findMatchingStyles(string $description, int $limit = 5): array
    {
        $styleScores = $this->calculateStyleScores($description);

        arsort($styleScores);

        $matches = [];
        $count = 0;

        foreach ($styleScores as $style => $score) {
            if ($count >= $limit) {
                break;
            }

            $matches[] = [
                'style' => $style,
                'score' => $score,
                'style_data' => $this->styleTaxonomy[$style] ?? null,
            ];

            $count++;
        }

        return $matches;
    }

    protected function styleToVector(array $styleData): array
    {
        $vector = [];
        $attributeList = [
            'clean', 'simple', 'uncluttered', 'neutral', 'sophisticated',
            'technical', 'functional', 'futuristic', 'pockets', 'waterproof',
            'urban', 'casual', 'bold', 'graphic', 'youth',
            'refined', 'graceful', 'luxury', 'classic', 'timeless',
            'experimental', 'innovative', 'deconstructed', 'artistic',
            'traditional', 'tailored', 'quality', 'enduring',
            'feminine', 'soft', 'delicate', 'lace', 'flowing',
            'rebellious', 'edgy', 'leather', 'studs', 'distressed',
        ];

        $attributes = $styleData['attributes'] ?? [];

        foreach ($attributeList as $attr) {
            $vector[] = in_array($attr, $attributes) ? 1.0 : 0.0;
        }

        while (count($vector) < 64) {
            $vector[] = 0;
        }

        return $vector;
    }

    protected function calculateStyleScores(string $description): array
    {
        $scores = [];
        $descLower = strtolower($description);

        foreach ($this->styleTaxonomy as $styleKey => $styleData) {
            $score = 0;
            $attributes = $styleData['attributes'] ?? [];

            foreach ($attributes as $attr) {
                if (str_contains($descLower, strtolower($attr))) {
                    $score += 0.15;
                }
            }

            if (str_contains($descLower, strtolower($styleData['name']))) {
                $score += 0.4;
            }

            $scores[$styleKey] = min(1.0, $score);
        }

        arsort($scores);

        return $scores;
    }

    protected function findDominantStyle(array $styleScores): ?string
    {
        if (empty($styleScores)) {
            return null;
        }

        $maxScore = max($styleScores);

        if ($maxScore < 0.2) {
            return null;
        }

        return array_search($maxScore, $styleScores);
    }

    protected function styleScoresToVector(array $styleScores): array
    {
        $vector = [];
        $styleKeys = array_keys($this->styleTaxonomy);

        foreach ($styleKeys as $styleKey) {
            $vector[] = $styleScores[$styleKey] ?? 0;
        }

        while (count($vector) < 32) {
            $vector[] = 0;
        }

        return $vector;
    }

    protected function getRelatedStyles(string $styleName): array
    {
        $styleKey = strtolower($styleName);
        $relationships = $this->styleRelationships[$styleKey] ?? [];

        arsort($relationships);

        $related = [];
        foreach ($relationships as $relatedStyle => $score) {
            $related[] = [
                'style' => $relatedStyle,
                'similarity' => $score,
                'style_data' => $this->styleTaxonomy[$relatedStyle] ?? null,
            ];
        }

        return $related;
    }

    public function getStyleTaxonomy(): array
    {
        return $this->styleTaxonomy;
    }

    public function getAvailableStyles(): array
    {
        return array_keys($this->styleTaxonomy);
    }

    public function toArray(): array
    {
        return [
            'style_taxonomy_count' => count($this->styleTaxonomy),
            'available_styles' => $this->getAvailableStyles(),
            'style_taxonomy' => $this->styleTaxonomy,
        ];
    }
}
