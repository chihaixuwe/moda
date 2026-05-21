<?php

namespace App\AI\Intelligence;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FashionGenomeVector
{
    protected string $genomeId;
    protected array $config;
    protected array $genomeLibrary;
    protected array $vectorIndex;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const DIMENSION_FABRIC = 'fabric';
    public const DIMENSION_COLOR = 'color';
    public const DIMENSION_SILHOUETTE = 'silhouette';
    public const DIMENSION_WEIGHT = 'weight';
    public const DIMENSION_FINISH = 'finish';
    public const DIMENSION_STYLE = 'style';

    public function __construct(array $config = [])
    {
        $this->genomeId = uniqid('fashion_genome_', true);
        $this->config = array_merge([
            'vector_dimensions' => 128,
            'similarity_threshold' => 0.7,
            'enable_mock' => true,
        ], $config);
        $this->genomeLibrary = [];
        $this->vectorIndex = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getGenomeId(): string
    {
        return $this->genomeId;
    }

    public function createGenome(string $skuId, array $genomeData): array
    {
        Log::info("[FashionGenomeVector] Creating fashion genome", [
            'genome_id' => $this->genomeId,
            'sku_id' => $skuId,
        ]);

        $genome = [
            'genome_id' => uniqid('genome_', true),
            'sku_id' => $skuId,
            'genome_data' => $genomeData,
            'vector' => $this->generateVector($genomeData),
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->genomeLibrary[$skuId] = $genome;
        $this->indexGenome($genome);
        $this->updatedAt = Carbon::now();

        return $genome;
    }

    public function createGenomeFromAnalysis(string $skuId, array $analysisData): array
    {
        $genomeData = [
            self::DIMENSION_FABRIC => $analysisData['fabric'] ?? 'unknown',
            self::DIMENSION_COLOR => $analysisData['color'] ?? 'unknown',
            self::DIMENSION_SILHOUETTE => $analysisData['silhouette'] ?? 'unknown',
            self::DIMENSION_WEIGHT => $analysisData['weight_gsm'] ?? 250,
            self::DIMENSION_FINISH => $analysisData['finish'] ?? 'unknown',
            self::DIMENSION_STYLE => $analysisData['style_tags'] ?? [],
        ];

        return $this->createGenome($skuId, $genomeData);
    }

    protected function generateVector(array $genomeData): array
    {
        $vector = [];

        $fabricValues = [
            'heavy_cotton' => [0.9, 0.1, 0.0, 0.0],
            'denim' => [0.8, 0.2, 0.0, 0.1],
            'corduroy' => [0.7, 0.3, 0.2, 0.0],
            'twill' => [0.6, 0.4, 0.1, 0.0],
            'canvas' => [0.95, 0.05, 0.0, 0.1],
            'fleece' => [0.3, 0.7, 0.0, 0.2],
            'linen' => [0.2, 0.1, 0.7, 0.0],
            'knit' => [0.4, 0.6, 0.0, 0.1],
        ];

        $colorValues = [
            'maillard_brown' => [0.8, 0.4, 0.1, 0.0],
            'dusty_pink' => [0.9, 0.3, 0.5, 0.1],
            'sage_green' => [0.2, 0.7, 0.3, 0.1],
            'navy_blue' => [0.1, 0.2, 0.8, 0.1],
            'charcoal_gray' => [0.3, 0.3, 0.3, 0.2],
            'cream_white' => [0.9, 0.9, 0.85, 0.0],
            'burgundy_red' => [0.7, 0.1, 0.1, 0.2],
            'mustard_yellow' => [0.8, 0.7, 0.1, 0.0],
        ];

        $silhouetteValues = [
            'oversized' => [0.9, 0.8, 0.1, 0.0],
            'boxy' => [0.8, 0.9, 0.2, 0.0],
            'relaxed' => [0.6, 0.5, 0.3, 0.1],
            'drop_shoulder' => [0.7, 0.6, 0.2, 0.1],
            'dropped_waist' => [0.5, 0.4, 0.6, 0.1],
            'wide_leg' => [0.4, 0.3, 0.7, 0.1],
            'straight' => [0.3, 0.3, 0.4, 0.3],
            'tailored' => [0.1, 0.1, 0.2, 0.8],
        ];

        $fabric = $genomeData[self::DIMENSION_FABRIC] ?? 'unknown';
        $color = $genomeData[self::DIMENSION_COLOR] ?? 'unknown';
        $silhouette = $genomeData[self::DIMENSION_SILHOUETTE] ?? 'unknown';
        $weight = $genomeData[self::DIMENSION_WEIGHT] ?? 250;

        $vector = array_merge(
            $fabricValues[$fabric] ?? [0.5, 0.5, 0.5, 0.5],
            $colorValues[$color] ?? [0.5, 0.5, 0.5, 0.5],
            $silhouetteValues[$silhouette] ?? [0.5, 0.5, 0.5, 0.5],
            [$weight / 500],
            array_fill(0, $this->config['vector_dimensions'] - 17, mt_rand(0, 100) / 100)
        );

        return $vector;
    }

    protected function indexGenome(array $genome): void
    {
        $this->vectorIndex[$genome['sku_id']] = $genome['vector'];
    }

    public function calculateSimilarity(string $skuId1, string $skuId2): float
    {
        if (!isset($this->vectorIndex[$skuId1]) || !isset($this->vectorIndex[$skuId2])) {
            return 0.0;
        }

        $vec1 = $this->vectorIndex[$skuId1];
        $vec2 = $this->vectorIndex[$skuId2];

        $dotProduct = 0;
        $norm1 = 0;
        $norm2 = 0;

        for ($i = 0; $i < count($vec1); $i++) {
            $dotProduct += $vec1[$i] * $vec2[$i];
            $norm1 += $vec1[$i] * $vec1[$i];
            $norm2 += $vec2[$i] * $vec2[$i];
        }

        if ($norm1 === 0 || $norm2 === 0) {
            return 0.0;
        }

        return $dotProduct / (sqrt($norm1) * sqrt($norm2));
    }

    public function findSimilar(string $skuId, int $limit = 10, float $threshold = null): array
    {
        $threshold = $threshold ?? $this->config['similarity_threshold'];
        $similar = [];

        foreach ($this->genomeLibrary as $otherSkuId => $genome) {
            if ($otherSkuId === $skuId) {
                continue;
            }

            $similarity = $this->calculateSimilarity($skuId, $otherSkuId);

            if ($similarity >= $threshold) {
                $similar[] = [
                    'sku_id' => $otherSkuId,
                    'genome_id' => $genome['genome_id'],
                    'similarity' => $similarity,
                    'genome_data' => $genome['genome_data'],
                ];
            }
        }

        usort($similar, function($a, $b) {
            return $b['similarity'] <=> $a['similarity'];
        });

        return array_slice($similar, 0, $limit);
    }

    public function findSimilarToTrend(array $trendData, int $limit = 10): array
    {
        $similar = [];

        foreach ($this->genomeLibrary as $skuId => $genome) {
            $score = 0;

            if (isset($trendData['color']) && $genome['genome_data'][self::DIMENSION_COLOR] === $trendData['color']) {
                $score += 0.3;
            }

            if (isset($trendData['silhouette']) && $genome['genome_data'][self::DIMENSION_SILHOUETTE] === $trendData['silhouette']) {
                $score += 0.3;
            }

            if (isset($trendData['fabric']) && $genome['genome_data'][self::DIMENSION_FABRIC] === $trendData['fabric']) {
                $score += 0.2;
            }

            if (isset($trendData['style'])) {
                $styleOverlap = count(array_intersect(
                    (array)$trendData['style'],
                    (array)$genome['genome_data'][self::DIMENSION_STYLE]
                ));
                if ($styleOverlap > 0) {
                    $score += min(0.2, $styleOverlap * 0.1);
                }
            }

            if ($score > 0.3) {
                $similar[] = [
                    'sku_id' => $skuId,
                    'genome_id' => $genome['genome_id'],
                    'match_score' => $score,
                    'genome_data' => $genome['genome_data'],
                ];
            }
        }

        usort($similar, function($a, $b) {
            return $b['match_score'] <=> $a['match_score'];
        });

        return array_slice($similar, 0, $limit);
    }

    public function getGenome(string $skuId): ?array
    {
        return $this->genomeLibrary[$skuId] ?? null;
    }

    public function getGenomeLibrary(): array
    {
        return $this->genomeLibrary;
    }

    public function toArray(): array
    {
        return [
            'genome_id' => $this->genomeId,
            'config' => $this->config,
            'library_size' => count($this->genomeLibrary),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Fashion Genome Vector】\n";
        $text .= "Genome ID: {$this->genomeId}\n";
        $text .= "Vector Dimensions: {$this->config['vector_dimensions']}\n";
        $text .= "Similarity Threshold: " . number_format($this->config['similarity_threshold'] * 100, 1) . "%\n";
        $text .= "Library Size: " . count($this->genomeLibrary) . "\n";
        $text .= "👗 Purpose: Fashion genome vector library - converts silhouette/fabric/weight/color/trim to math vectors, calculates similarity (e.g., current long-sleeve A has 92% similarity to Milan street style explosion)\n";

        return $text;
    }
}
