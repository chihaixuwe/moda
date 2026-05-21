<?php

namespace App\AI\Reasoning;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class StyleReasoningEngine
{
    protected array $styleKnowledge;

    protected array $fusionRules;

    public function __construct()
    {
        $this->styleKnowledge = $this->initializeStyleKnowledge();
        $this->fusionRules = $this->initializeFusionRules();
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeStyleKnowledge(): array
    {
        return [
            'tokyo_techwear' => [
                'colors' => ['#000000', '#333333', '#666666', '#1a1a1a'],
                'fabrics' => ['nylon', 'polyester', 'technical', 'waterproof'],
                'silhouettes' => ['oversized', 'boxy', 'functional', 'layered'],
                'details' => ['pockets', 'zippers', 'straps', 'buckles'],
                'vibe' => 'futuristic',
            ],
            'milan_street' => [
                'colors' => ['#000000', '#2d2d2d', '#4a4a4a', '#c4a35a'],
                'fabrics' => ['wool', 'cashmere', 'leather', 'silk'],
                'silhouettes' => ['tailored', 'slim', 'structured', 'minimal'],
                'details' => ['clean lines', 'quality', 'subtle branding'],
                'vibe' => 'sophisticated',
            ],
            'paris_chic' => [
                'colors' => ['#000000', '#ffffff', '#8b0000', '#4a0080'],
                'fabrics' => ['silk', 'lace', 'tulle', 'wool'],
                'silhouettes' => ['elegant', 'flowing', 'feminine', 'draped'],
                'details' => ['embroidery', 'delicate', 'refined'],
                'vibe' => 'romantic',
            ],
            'new_york_edgy' => [
                'colors' => ['#000000', '#1a1a1a', '#cc0000', '#ffffff'],
                'fabrics' => ['denim', 'leather', 'cotton', 'canvas'],
                'silhouettes' => ['relaxed', 'layered', 'mix-match'],
                'details' => ['distressed', 'graphic', 'bold'],
                'vibe' => 'urban',
            ],
            'london_punk' => [
                'colors' => ['#000000', '#ff0000', '#ffff00', '#00ff00'],
                'fabrics' => ['leather', 'denim', 'vinyl', 'mesh'],
                'silhouettes' => ['tight', 'asymmetric', 'deconstructed'],
                'details' => ['studs', 'chains', 'safety pins'],
                'vibe' => 'rebellious',
            ],
        ];
    }

    protected function initializeFusionRules(): array
    {
        return [
            'color_fusion' => [
                'method' => 'palette_mixing',
                'weight_ratio' => 0.5,
            ],
            'fabric_fusion' => [
                'method' => 'complementary_selection',
                'max_fabrics' => 3,
            ],
            'silhouette_fusion' => [
                'method' => 'hybrid_shaping',
                'dominance_threshold' => 0.6,
            ],
        ];
    }

    public function reasonStyle(string $userQuery): array
    {
        $reasoningId = uniqid('style_reasoning_', true);

        Log::info('[StyleReasoningEngine] Reasoning style from query', [
            'reasoning_id' => $reasoningId,
            'query' => $userQuery,
        ]);

        $result = [
            'reasoning_id' => $reasoningId,
            'query' => $userQuery,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'identified_styles' => [],
            'style_breakdown' => [],
            'fusion_recommendation' => null,
            'confidence' => 0.0,
        ];

        $identifiedStyles = $this->identifyStyles($userQuery);
        $result['identified_styles'] = $identifiedStyles;

        $styleBreakdown = [];
        foreach ($identifiedStyles as $style) {
            $styleBreakdown[$style] = $this->getStyleAttributes($style);
        }
        $result['style_breakdown'] = $styleBreakdown;

        if (count($identifiedStyles) >= 2) {
            $result['fusion_recommendation'] = $this->fuseStyles($identifiedStyles);
        }

        $result['confidence'] = $this->calculateConfidence($identifiedStyles);

        Log::info('[StyleReasoningEngine] Style reasoning complete', [
            'reasoning_id' => $reasoningId,
            'styles_count' => count($identifiedStyles),
            'confidence' => $result['confidence'],
        ]);

        return $result;
    }

    protected function identifyStyles(string $query): array
    {
        $styles = [];
        $queryLower = strtolower($query);

        $styleKeywords = [
            'tokyo_techwear' => ['tokyo', 'techwear', '机能', 'future', 'futuristic', 'technical'],
            'milan_street' => ['milan', 'milano', 'italian', 'sophisticated', 'minimal', 'elegant'],
            'paris_chic' => ['paris', 'french', 'chic', 'romantic', 'elegant', 'luxury'],
            'new_york_edgy' => ['new york', 'nyc', 'edgy', 'urban', 'street', 'grunge'],
            'london_punk' => ['london', 'punk', 'rebellious', 'rock', 'alternative'],
        ];

        foreach ($styleKeywords as $style => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($queryLower, $keyword)) {
                    $styles[] = $style;
                    break;
                }
            }
        }

        return array_unique($styles);
    }

    protected function getStyleAttributes(string $style): array
    {
        return $this->styleKnowledge[$style] ?? [
            'colors' => ['#000000'],
            'fabrics' => ['cotton'],
            'silhouettes' => ['classic'],
            'details' => [],
            'vibe' => 'neutral',
        ];
    }

    protected function fuseStyles(array $styles): array
    {
        if (count($styles) < 2) {
            return [];
        }

        $primary = $styles[0];
        $secondary = $styles[1];

        $primaryAttrs = $this->getStyleAttributes($primary);
        $secondaryAttrs = $this->getStyleAttributes($secondary);

        return [
            'fused_colors' => $this->fuseColors($primaryAttrs['colors'], $secondaryAttrs['colors']),
            'fused_fabrics' => $this->fuseFabrics($primaryAttrs['fabrics'], $secondaryAttrs['fabrics']),
            'fused_silhouettes' => $this->fuseSilhouettes($primaryAttrs['silhouettes'], $secondaryAttrs['silhouettes']),
            'fused_details' => array_merge($primaryAttrs['details'], $secondaryAttrs['details']),
            'vibe_description' => "{$primaryAttrs['vibe']} meets {$secondaryAttrs['vibe']}",
            'style_description' => $this->generateFusionDescription($primary, $secondary),
        ];
    }

    protected function fuseColors(array $colors1, array $colors2): array
    {
        $fused = [];
        $half1 = array_slice($colors1, 0, ceil(count($colors1) / 2));
        $half2 = array_slice($colors2, 0, ceil(count($colors2) / 2));
        return array_unique(array_merge($half1, $half2));
    }

    protected function fuseFabrics(array $fabrics1, array $fabrics2): array
    {
        $fused = [];
        $max = $this->fusionRules['fabric_fusion']['max_fabrics'];
        return array_slice(array_unique(array_merge($fabrics1, $fabrics2)), 0, $max);
    }

    protected function fuseSilhouettes(array $s1, array $s2): array
    {
        return array_unique(array_merge($s1, $s2));
    }

    protected function generateFusionDescription(string $style1, string $style2): string
    {
        $descriptions = [
            'tokyo_techwear' => 'Tokyo techwear\'s functional futurism',
            'milan_street' => 'Milan\'s sophisticated minimalism',
            'paris_chic' => 'Parisian romantic elegance',
            'new_york_edgy' => 'New York\'s urban edge',
            'london_punk' => 'London\'s rebellious spirit',
        ];

        $d1 = $descriptions[$style1] ?? $style1;
        $d2 = $descriptions[$style2] ?? $style2;

        return "{$d1} fused with {$d2}";
    }

    protected function calculateConfidence(array $styles): float
    {
        if (empty($styles)) {
            return 0.0;
        }
        return min(0.95, 0.5 + (count($styles) * 0.15));
    }

    public function getAvailableStyles(): array
    {
        return array_keys($this->styleKnowledge);
    }

    public function toArray(): array
    {
        return [
            'style_knowledge_count' => count($this->styleKnowledge),
            'available_styles' => $this->getAvailableStyles(),
            'fusion_rules' => $this->fusionRules,
        ];
    }
}
