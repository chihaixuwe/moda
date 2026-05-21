<?php

namespace App\AI\Identity;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class TasteDNA
{
    protected string $dnaId;

    protected array $dnaSequences;

    protected array $geneExpressions;

    protected array $mutationHistory;

    public const GENE_STYLE_ORIENTATION = 'style_orientation';
    public const GENE_COLOR_PREFERENCE = 'color_preference';
    public const GENE_FABRIC_AFFINITY = 'fabric_affinity';
    public const GENE_SILHOUETTE_PREFERENCE = 'silhouette_preference';
    public const GENE_BRAND_AFFINITY = 'brand_affinity';
    public const GENE_OCCASION_ORIENTATION = 'occasion_orientation';
    public const GENE_RISK_TOLERANCE = 'risk_tolerance';
    public const GENE_BUDGET_ORIENTATION = 'budget_orientation';
    public const GENE_TREND_SENSITIVITY = 'trend_sensitivity';
    public const GENE_SOCIAL_ORIENTATION = 'social_orientation';

    public const ALLELE_MINIMAL = 'minimal';
    public const ALLELE_MAXIMAL = 'maximal';
    public const ALLELE_CLASSIC = 'classic';
    public const ALLELE_AVANT_GARDE = 'avant_garde';
    public const ALLELE_STREET = 'street';
    public const ALLELE_LUXURY = 'luxury';
    public const ALLELE_SPORTY = 'sporty';
    public const ALLELE_ROMANTIC = 'romantic';

    public function __construct()
    {
        $this->dnaId = uniqid('taste_dna_', true);
        $this->dnaSequences = [];
        $this->geneExpressions = [];
        $this->mutationHistory = [];

        Log::info('[TasteDNA] Taste DNA initialized', [
            'dna_id' => $this->dnaId,
        ]);
    }

    public static function make(): self
    {
        return new self();
    }

    public function initializeDNA(string $userId, array $initialData = []): array
    {
        $initializationId = uniqid('dna_init_', true);

        Log::info('[TasteDNA] Initializing taste DNA', [
            'initialization_id' => $initializationId,
            'user_id' => $userId,
        ]);

        $dna = [
            'dna_id' => $this->dnaId,
            'user_id' => $userId,
            'genes' => [
                self::GENE_STYLE_ORIENTATION => $this->initializeGene(self::GENE_STYLE_ORIENTATION, $initialData),
                self::GENE_COLOR_PREFERENCE => $this->initializeGene(self::GENE_COLOR_PREFERENCE, $initialData),
                self::GENE_FABRIC_AFFINITY => $this->initializeGene(self::GENE_FABRIC_AFFINITY, $initialData),
                self::GENE_SILHOUETTE_PREFERENCE => $this->initializeGene(self::GENE_SILHOUETTE_PREFERENCE, $initialData),
                self::GENE_BRAND_AFFINITY => $this->initializeGene(self::GENE_BRAND_AFFINITY, $initialData),
                self::GENE_OCCASION_ORIENTATION => $this->initializeGene(self::GENE_OCCASION_ORIENTATION, $initialData),
                self::GENE_RISK_TOLERANCE => $this->initializeGene(self::GENE_RISK_TOLERANCE, $initialData),
                self::GENE_BUDGET_ORIENTATION => $this->initializeGene(self::GENE_BUDGET_ORIENTATION, $initialData),
                self::GENE_TREND_SENSITIVITY => $this->initializeGene(self::GENE_TREND_SENSITIVITY, $initialData),
                self::GENE_SOCIAL_ORIENTATION => $this->initializeGene(self::GENE_SOCIAL_ORIENTATION, $initialData),
            ],
            'expression_levels' => [],
            'created_at' => Carbon::now()->toDateTimeString(),
            'last_updated_at' => Carbon::now()->toDateTimeString(),
            'generation' => 1,
            'confidence' => 0.3,
        ];

        $dna['expression_levels'] = $this->calculateExpressionLevels($dna['genes']);

        $this->dnaSequences[$userId] = $dna;
        $this->recordMutation($userId, 'initialized', $dna);

        return [
            'initialization_id' => $initializationId,
            'dna_id' => $this->dnaId,
            'user_id' => $userId,
            'dna' => $dna,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function initializeGene(string $geneType, array $initialData): array
    {
        $defaults = [
            self::GENE_STYLE_ORIENTATION => [
                'alleles' => [self::ALLELE_MINIMAL, self::ALLELE_CLASSIC],
                'dominant_allele' => self::ALLELE_MINIMAL,
                'expression_strength' => 0.5,
                'mutation_rate' => 0.1,
            ],
            self::GENE_COLOR_PREFERENCE => [
                'alleles' => ['dark', 'neutral'],
                'dominant_allele' => 'dark',
                'expression_strength' => 0.5,
                'mutation_rate' => 0.15,
            ],
            self::GENE_FABRIC_AFFINITY => [
                'alleles' => ['cotton', 'wool'],
                'dominant_allele' => 'cotton',
                'expression_strength' => 0.5,
                'mutation_rate' => 0.12,
            ],
            self::GENE_SILHOUETTE_PREFERENCE => [
                'alleles' => ['tailored', 'relaxed'],
                'dominant_allele' => 'tailored',
                'expression_strength' => 0.5,
                'mutation_rate' => 0.1,
            ],
            self::GENE_BRAND_AFFINITY => [
                'alleles' => ['independent', 'designer'],
                'dominant_allele' => 'independent',
                'expression_strength' => 0.5,
                'mutation_rate' => 0.08,
            ],
            self::GENE_OCCASION_ORIENTATION => [
                'alleles' => ['everyday', 'special'],
                'dominant_allele' => 'everyday',
                'expression_strength' => 0.5,
                'mutation_rate' => 0.1,
            ],
            self::GENE_RISK_TOLERANCE => [
                'alleles' => ['conservative', 'moderate'],
                'dominant_allele' => 'moderate',
                'expression_strength' => 0.5,
                'mutation_rate' => 0.05,
            ],
            self::GENE_BUDGET_ORIENTATION => [
                'alleles' => ['value', 'premium'],
                'dominant_allele' => 'value',
                'expression_strength' => 0.5,
                'mutation_rate' => 0.08,
            ],
            self::GENE_TREND_SENSITIVITY => [
                'alleles' => ['trend_follower', 'trend_setter'],
                'dominant_allele' => 'trend_follower',
                'expression_strength' => 0.5,
                'mutation_rate' => 0.12,
            ],
            self::GENE_SOCIAL_ORIENTATION => [
                'alleles' => ['individual', 'social'],
                'dominant_allele' => 'individual',
                'expression_strength' => 0.5,
                'mutation_rate' => 0.08,
            ],
        ];

        return $defaults[$geneType] ?? [
            'alleles' => ['neutral'],
            'dominant_allele' => 'neutral',
            'expression_strength' => 0.5,
            'mutation_rate' => 0.1,
        ];
    }

    public function expressGene(string $userId, string $geneType, string $allele, float $expressionChange = 0.1): array
    {
        if (!isset($this->dnaSequences[$userId])) {
            return [
                'success' => false,
                'error' => 'DNA not initialized for user',
            ];
        }

        $dna = &$this->dnaSequences[$userId];

        if (!isset($dna['genes'][$geneType])) {
            return [
                'success' => false,
                'error' => 'Gene not found',
            ];
        }

        $gene = &$dna['genes'][$geneType];
        $oldExpression = $gene['expression_strength'];
        $newExpression = max(0.0, min(1.0, $oldExpression + $expressionChange));

        $gene['expression_strength'] = $newExpression;

        if (!in_array($allele, $gene['alleles'])) {
            $gene['alleles'][] = $allele;
        }

        $dna['expression_levels'] = $this->calculateExpressionLevels($dna['genes']);
        $dna['last_updated_at'] = Carbon::now()->toDateTimeString();
        $dna['generation']++;

        $this->recordMutation($userId, 'gene_expression', [
            'gene' => $geneType,
            'allele' => $allele,
            'old_expression' => $oldExpression,
            'new_expression' => $newExpression,
        ]);

        Log::info('[TasteDNA] Gene expressed', [
            'user_id' => $userId,
            'gene' => $geneType,
            'allele' => $allele,
            'expression_change' => $expressionChange,
        ]);

        return [
            'success' => true,
            'user_id' => $userId,
            'gene' => $geneType,
            'allele' => $allele,
            'old_expression' => $oldExpression,
            'new_expression' => $newExpression,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function mutateGene(string $userId, string $geneType, string $newDominantAllele): array
    {
        if (!isset($this->dnaSequences[$userId])) {
            return [
                'success' => false,
                'error' => 'DNA not initialized for user',
            ];
        }

        $dna = &$this->dnaSequences[$userId];
        $gene = &$dna['genes'][$geneType];
        $oldDominant = $gene['dominant_allele'];

        $gene['dominant_allele'] = $newDominantAllele;

        if (!in_array($newDominantAllele, $gene['alleles'])) {
            $gene['alleles'][] = $newDominantAllele;
        }

        $dna['expression_levels'] = $this->calculateExpressionLevels($dna['genes']);
        $dna['last_updated_at'] = Carbon::now()->toDateTimeString();
        $dna['generation']++;

        $this->recordMutation($userId, 'gene_mutation', [
            'gene' => $geneType,
            'old_dominant' => $oldDominant,
            'new_dominant' => $newDominantAllele,
        ]);

        Log::info('[TasteDNA] Gene mutated', [
            'user_id' => $userId,
            'gene' => $geneType,
            'old_dominant' => $oldDominant,
            'new_dominant' => $newDominantAllele,
        ]);

        return [
            'success' => true,
            'user_id' => $userId,
            'gene' => $geneType,
            'old_dominant' => $oldDominant,
            'new_dominant' => $newDominantAllele,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function getDNA(string $userId): array
    {
        if (!isset($this->dnaSequences[$userId])) {
            return [
                'success' => false,
                'error' => 'DNA not found for user',
            ];
        }

        $dna = $this->dnaSequences[$userId];
        $phenotype = $this->calculatePhenotype($dna);
        $tasteProfile = $this->generateTasteProfile($dna);

        return [
            'success' => true,
            'dna_id' => $this->dnaId,
            'user_id' => $userId,
            'dna' => $dna,
            'phenotype' => $phenotype,
            'taste_profile' => $tasteProfile,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function calculateExpressionLevels(array $genes): array
    {
        $levels = [];

        foreach ($genes as $geneType => $gene) {
            $levels[$geneType] = $gene['expression_strength'];
        }

        return $levels;
    }

    protected function calculatePhenotype(array $dna): array
    {
        $genes = $dna['genes'];

        return [
            'style_profile' => [
                'dominant_style' => $genes[self::GENE_STYLE_ORIENTATION]['dominant_allele'],
                'style_strength' => $genes[self::GENE_STYLE_ORIENTATION]['expression_strength'],
            ],
            'color_profile' => [
                'dominant_colors' => $genes[self::GENE_COLOR_PREFERENCE]['alleles'],
                'color_strength' => $genes[self::GENE_COLOR_PREFERENCE]['expression_strength'],
            ],
            'fabric_profile' => [
                'preferred_fabrics' => $genes[self::GENE_FABRIC_AFFINITY]['alleles'],
                'fabric_strength' => $genes[self::GENE_FABRIC_AFFINITY]['expression_strength'],
            ],
            'risk_profile' => [
                'risk_level' => $genes[self::GENE_RISK_TOLERANCE]['dominant_allele'],
                'risk_tolerance' => $genes[self::GENE_RISK_TOLERANCE]['expression_strength'],
            ],
            'trend_profile' => [
                'trend_orientation' => $genes[self::GENE_TREND_SENSITIVITY]['dominant_allele'],
                'trend_sensitivity' => $genes[self::GENE_TREND_SENSITIVITY]['expression_strength'],
            ],
        ];
    }

    protected function generateTasteProfile(array $dna): array
    {
        $genes = $dna['genes'];
        $expression = $dna['expression_levels'];

        return [
            'style_signature' => $this->generateStyleSignature($genes),
            'signature_colors' => $this->generateSignatureColors($genes),
            'preferred_fabrics' => $genes[self::GENE_FABRIC_AFFINITY]['alleles'],
            'silhouette_preference' => $genes[self::GENE_SILHOUETTE_PREFERENCE]['dominant_allele'],
            'brand_affinity' => $genes[self::GENE_BRAND_AFFINITY]['dominant_allele'],
            'occasion_focus' => $genes[self::GENE_OCCASION_ORIENTATION]['dominant_allele'],
            'risk_level' => $genes[self::GENE_RISK_TOLERANCE]['dominant_allele'],
            'budget_orientation' => $genes[self::GENE_BUDGET_ORIENTATION]['dominant_allele'],
            'trend_response' => $genes[self::GENE_TREND_SENSITIVITY]['dominant_allele'],
            'social_orientation' => $genes[self::GENE_SOCIAL_ORIENTATION]['dominant_allele'],
            'overall_taste_score' => array_sum($expression) / count($expression),
        ];
    }

    protected function generateStyleSignature(array $genes): array
    {
        $styleGene = $genes[self::GENE_STYLE_ORIENTATION];
        $dominant = $styleGene['dominant_allele'];
        $alleles = $styleGene['alleles'];

        return [
            'primary_style' => $dominant,
            'secondary_styles' => array_diff($alleles, [$dominant]),
            'style_mix' => array_combine($alleles, array_fill(0, count($alleles), 1 / count($alleles))),
        ];
    }

    protected function generateSignatureColors(array $genes): array
    {
        $colorGene = $genes[self::GENE_COLOR_PREFERENCE];
        return [
            'primary_colors' => $colorGene['alleles'],
            'dominant_color' => $colorGene['dominant_allele'],
            'color_palette' => $this->expandColorPalette($colorGene['alleles']),
        ];
    }

    protected function expandColorPalette(array $baseColors): array
    {
        $expanded = [];

        $colorMap = [
            'dark' => ['#000000', '#1a1a1a', '#333333'],
            'neutral' => ['#666666', '#999999', '#CCCCCC'],
            'bright' => ['#FFFFFF', '#FFD700', '#FF6B6B'],
            'warm' => ['#8B4513', '#CD853F', '#D2691E'],
            'cool' => ['#4169E1', '#00CED1', '#20B2AA'],
        ];

        foreach ($baseColors as $color) {
            if (isset($colorMap[$color])) {
                $expanded = array_merge($expanded, $colorMap[$color]);
            }
        }

        return array_unique($expanded);
    }

    protected function recordMutation(string $userId, string $mutationType, array $data): void
    {
        $this->mutationHistory[] = [
            'user_id' => $userId,
            'mutation_type' => $mutationType,
            'data' => $data,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->mutationHistory) > 10000) {
            array_shift($this->mutationHistory);
        }
    }

    public function getDNASequences(): array
    {
        return $this->dnaSequences;
    }

    public function getMutationHistory(string $userId = null, int $limit = 50): array
    {
        $history = $this->mutationHistory;

        if ($userId) {
            $history = array_filter($history, fn($h) => $h['user_id'] === $userId);
        }

        return array_slice(array_reverse($history), 0, $limit);
    }

    public function toArray(): array
    {
        return [
            'dna_id' => $this->dnaId,
            'sequences_count' => count($this->dnaSequences),
            'mutation_history_count' => count($this->mutationHistory),
        ];
    }
}
