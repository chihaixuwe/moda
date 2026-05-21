<?php

namespace App\AI\Cognition;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class IntentResolutionEngine
{
    protected string $resolverId;

    protected array $intentPatterns;

    protected array $entityExtractors;

    protected array $resolutionHistory;

    public const INTENT_STYLE_RECOMMENDATION = 'style_recommendation';
    public const INTENT_PRODUCT_SEARCH = 'product_search';
    public const INTENT_OUTFIT_PLANNING = 'outfit_planning';
    public const INTENT_TREND_EXPLORATION = 'trend_exploration';
    public const INTENT_SIZE_GUIDANCE = 'size_guidance';
    public const INTENT_PRICE_RANGE = 'price_range';
    public const INTENT_BRAND_PREFERENCE = 'brand_preference';
    public const INTENT_OCCASION_DRESSING = 'occasion_dressing';
    public const INTENT_BUDGET_ALLOCATION = 'budget_allocation';
    public const INTENT_PERSONAL_STYLING = 'personal_styling';
    public const INTENT_UNKNOWN = 'unknown';

    public const ENTITY_BUDGET = 'budget';
    public const ENTITY_BRAND = 'brand';
    public const ENTITY_COLOR = 'color';
    public const ENTITY_SIZE = 'size';
    public const ENTITY_OCCASION = 'occasion';
    public const ENTITY_STYLE = 'style';
    public const ENTITY_CATEGORY = 'category';
    public const ENTITY_PRICE = 'price';
    public const ENTITY_MATERIAL = 'material';
    public const ENTITY_SEASON = 'season';
    public const ENTITY_TIMEFRAME = 'timeframe';

    public function __construct()
    {
        $this->resolverId = uniqid('intent_resolver_', true);
        $this->intentPatterns = $this->initializeIntentPatterns();
        $this->entityExtractors = $this->initializeEntityExtractors();
        $this->resolutionHistory = [];

        Log::info('[IntentResolutionEngine] Intent Resolution Engine initialized', [
            'resolver_id' => $this->resolverId,
        ]);
    }

    public static function make(): self
    {
        return new self();
    }

    protected function initializeIntentPatterns(): array
    {
        return [
            self::INTENT_STYLE_RECOMMENDATION => [
                'patterns' => ['like', 'similar to', 'such as', 'recommend', 'suggest', 'show me', 'looking for', 'want something', 'in the mood'],
                'priority' => 0.9,
            ],
            self::INTENT_PRODUCT_SEARCH => [
                'patterns' => ['search', 'find', 'where is', 'look for', 'looking for', 'find me'],
                'priority' => 0.85,
            ],
            self::INTENT_OUTFIT_PLANNING => [
                'patterns' => ['outfit', 'wear with', 'goes with', 'match with', 'pair with', 'what to wear', 'complete the look'],
                'priority' => 0.9,
            ],
            self::INTENT_TREND_EXPLORATION => [
                'patterns' => ['trend', 'fashion trend', 'what\'s in', 'popular now', 'hot right now', 'trending'],
                'priority' => 0.8,
            ],
            self::INTENT_SIZE_GUIDANCE => [
                'patterns' => ['size', 'fit', 'what size', 'should i get', 'large or small', 'medium', 'sizing'],
                'priority' => 0.85,
            ],
            self::INTENT_PRICE_RANGE => [
                'patterns' => ['price', 'how much', 'cost', 'budget', 'under', 'less than', 'over', 'more than', 'affordable', 'cheap', 'expensive'],
                'priority' => 0.8,
            ],
            self::INTENT_BRAND_PREFERENCE => [
                'patterns' => ['prada', 'balenciaga', 'rick owens', 'acronym', 'yohji', 'gucci', 'louis vuitton', 'dior', 'chanel'],
                'priority' => 0.75,
            ],
            self::INTENT_OCCASION_DRESSING => [
                'patterns' => ['wedding', 'party', 'date', 'work', 'office', 'casual', 'formal', 'interview', 'vacation', 'beach'],
                'priority' => 0.9,
            ],
            self::INTENT_BUDGET_ALLOCATION => [
                'patterns' => ['budget', 'spend', 'how much to spend', 'allocate', 'investment', 'worth it'],
                'priority' => 0.85,
            ],
            self::INTENT_PERSONAL_STYLING => [
                'patterns' => ['my style', 'personal stylist', 'dress me', 'make me look', 'what suits me', 'for my body', 'style me'],
                'priority' => 0.95,
            ],
        ];
    }

    protected function initializeEntityExtractors(): array
    {
        return [
            self::ENTITY_BUDGET => [
                'patterns' => ['\d+€', '€\d+', '\d+ euro', '\d+ dollars', '\$?\d+(?:,\d+)*(?:\.\d+)?', 'budget of \d+', 'under \d+', 'less than \d+'],
                'type' => 'currency',
            ],
            self::ENTITY_BRAND => [
                'patterns' => ['prada', 'balenciaga', 'rick owens', 'acronym', 'yohji yamamoto', 'gucci', 'louis vuitton', 'dior', 'chanel', 'the row', 'maison margiela'],
                'type' => 'brand',
            ],
            self::ENTITY_COLOR => [
                'patterns' => ['black', 'white', 'red', 'blue', 'green', 'yellow', 'pink', 'purple', 'orange', 'brown', 'gray', 'grey', 'beige', 'navy', 'burgundy', 'khaki'],
                'type' => 'color',
            ],
            self::ENTITY_SIZE => [
                'patterns' => ['xs', 'extra small', 's', 'small', 'm', 'medium', 'l', 'large', 'xl', 'extra large', 'xxl', 'xxxl', 'size \d+'],
                'type' => 'size',
            ],
            self::ENTITY_OCCASION => [
                'patterns' => ['wedding', 'party', 'date', 'work', 'office', 'casual', 'formal', 'interview', 'vacation', 'beach', 'night out', 'club', 'dinner'],
                'type' => 'occasion',
            ],
            self::ENTITY_STYLE => [
                'patterns' => ['minimal', 'techwear', 'streetwear', 'elegant', 'classic', 'romantic', 'avant garde', 'punk', 'grunge', 'bohemian', 'sporty', 'chic'],
                'type' => 'style',
            ],
            self::ENTITY_CATEGORY => [
                'patterns' => ['jacket', 'coat', 'pants', 'trousers', 'shirt', 'dress', 'skirt', 'shoes', 'boots', 'sneakers', 'accessory', 'bag', 'belt'],
                'type' => 'category',
            ],
            self::ENTITY_SEASON => [
                'patterns' => ['spring', 'summer', 'autumn', 'fall', 'winter', 'fw\d{2}', 'ss\d{2}'],
                'type' => 'season',
            ],
        ];
    }

    public function resolve(string $query, array $context = []): array
    {
        $resolutionId = uniqid('intent_resolution_', true);

        Log::info('[IntentResolutionEngine] Resolving intent', [
            'resolution_id' => $resolutionId,
            'query' => substr($query, 0, 100),
        ]);

        $result = [
            'resolution_id' => $resolutionId,
            'resolver_id' => $this->resolverId,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'query' => $query,
            'context' => $context,
            'primary_intent' => null,
            'confidence' => 0.0,
            'secondary_intents' => [],
            'entities' => [],
            'interpretation' => null,
        ];

        $queryLower = strtolower($query);

        $intentScores = [];
        foreach ($this->intentPatterns as $intent => $config) {
            $score = $this->calculateIntentScore($queryLower, $config['patterns']);
            if ($score > 0) {
                $intentScores[$intent] = $score * $config['priority'];
            }
        }

        arsort($intentScores);

        if (!empty($intentScores)) {
            $result['primary_intent'] = array_key_first($intentScores);
            $result['confidence'] = array_shift($intentScores);
            $result['secondary_intents'] = array_slice($intentScores, 0, 3, true);
        } else {
            $result['primary_intent'] = self::INTENT_UNKNOWN;
            $result['confidence'] = 0.3;
        }

        $result['entities'] = $this->extractEntities($query);
        $result['interpretation'] = $this->generateInterpretation($result);

        $this->recordResolution($result);

        Log::info('[IntentResolutionEngine] Intent resolution complete', [
            'resolution_id' => $resolutionId,
            'primary_intent' => $result['primary_intent'],
            'confidence' => $result['confidence'],
        ]);

        return $result;
    }

    protected function calculateIntentScore(string $queryLower, array $patterns): float
    {
        $matches = 0;

        foreach ($patterns as $pattern) {
            if (str_contains($queryLower, strtolower($pattern))) {
                $matches++;
            }
        }

        if ($matches === 0) {
            return 0;
        }

        return min(1.0, $matches / max(1, count($patterns)) * 2);
    }

    protected function extractEntities(string $query): array
    {
        $entities = [];
        $queryLower = strtolower($query);

        foreach ($this->entityExtractors as $entityType => $config) {
            foreach ($config['patterns'] as $pattern) {
                if (preg_match_all('/\b(' . preg_quote($pattern, '/') . ')\b/i', $query, $matches)) {
                    foreach ($matches[0] as $match) {
                        $entities[] = [
                            'entity_type' => $entityType,
                            'value' => $match,
                            'normalized_value' => strtolower($match),
                        ];
                    }
                }
            }
        }

        return $entities;
    }

    protected function generateInterpretation(array $result): array
    {
        $intent = $result['primary_intent'];
        $entities = $result['entities'];

        $interpretation = [
            'needs_style_recommendation' => in_array($intent, [self::INTENT_STYLE_RECOMMENDATION, self::INTENT_PERSONAL_STYLING]),
            'needs_product_search' => $intent === self::INTENT_PRODUCT_SEARCH,
            'needs_outfit_planning' => $intent === self::INTENT_OUTFIT_PLANNING,
            'needs_trend_info' => $intent === self::INTENT_TREND_EXPLORATION,
            'needs_size_guidance' => $intent === self::INTENT_SIZE_GUIDANCE,
            'has_budget_constraint' => !empty(array_filter($entities, fn($e) => $e['entity_type'] === self::ENTITY_BUDGET)),
            'has_brand_preference' => !empty(array_filter($entities, fn($e) => $e['entity_type'] === self::ENTITY_BRAND)),
            'has_color_preference' => !empty(array_filter($entities, fn($e) => $e['entity_type'] === self::ENTITY_COLOR)),
            'has_occasion' => !empty(array_filter($entities, fn($e) => $e['entity_type'] === self::ENTITY_OCCASION)),
            'has_style_reference' => !empty(array_filter($entities, fn($e) => $e['entity_type'] === self::ENTITY_STYLE)),
        ];

        $interpretation['required_actions'] = $this->determineRequiredActions($interpretation);

        return $interpretation;
    }

    protected function determineRequiredActions(array $interpretation): array
    {
        $actions = [];

        if ($interpretation['needs_style_recommendation']) {
            $actions[] = 'style_reasoning';
        }

        if ($interpretation['needs_product_search']) {
            $actions[] = 'product_search';
        }

        if ($interpretation['needs_outfit_planning']) {
            $actions[] = 'outfit_composition';
        }

        if ($interpretation['needs_trend_info']) {
            $actions[] = 'trend_analysis';
        }

        if ($interpretation['has_budget_constraint']) {
            $actions[] = 'budget_filtering';
        }

        return $actions;
    }

    protected function recordResolution(array $result): void
    {
        $this->resolutionHistory[] = [
            'resolution_id' => $result['resolution_id'],
            'primary_intent' => $result['primary_intent'],
            'confidence' => $result['confidence'],
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->resolutionHistory) > 1000) {
            array_shift($this->resolutionHistory);
        }
    }

    public function getEntityValues(string $entityType, array $entities): array
    {
        $filtered = array_filter($entities, fn($e) => $e['entity_type'] === $entityType);
        return array_unique(array_column($filtered, 'value'));
    }

    public function getRecentResolutions(int $limit = 10): array
    {
        return array_slice(array_reverse($this->resolutionHistory), 0, $limit);
    }

    public function toArray(): array
    {
        return [
            'resolver_id' => $this->resolverId,
            'intent_patterns_count' => count($this->intentPatterns),
            'entity_extractors_count' => count($this->entityExtractors),
            'history_count' => count($this->resolutionHistory),
            'available_intents' => array_keys($this->intentPatterns),
            'available_entities' => array_keys($this->entityExtractors),
        ];
    }
}
