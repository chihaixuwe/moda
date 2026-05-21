<?php

namespace App\AI\CEO;

use App\AI\Metrics\TrendMetrics;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class GrowthEngine
{
    protected TrendMetrics $trendMetrics;

    public function __construct(TrendMetrics $trendMetrics)
    {
        $this->trendMetrics = $trendMetrics;
    }

    public function generateGrowthIdeas(): array
    {
        $trends = $this->trendMetrics->collect();
        $ideas = [];

        $styleIdeas = $this->generateStyleGrowthIdeas($trends);
        $ideas = array_merge($ideas, $styleIdeas);

        $seasonalIdeas = $this->generateSeasonalGrowthIdeas($trends);
        $ideas = array_merge($ideas, $seasonalIdeas);

        $productIdeas = $this->generateProductExpansionIdeas($trends);
        $ideas = array_merge($ideas, $productIdeas);

        $channelIdeas = $this->generateChannelExpansionIdeas($trends);
        $ideas = array_merge($ideas, $channelIdeas);

        usort($ideas, function ($a, $b) {
            $priorityOrder = ['high' => 0, 'medium' => 1, 'low' => 2];
            return ($priorityOrder[$a['priority']] ?? 99) <=> ($priorityOrder[$b['priority']] ?? 99);
        });

        return $ideas;
    }

    protected function generateStyleGrowthIdeas(array $trends): array
    {
        $ideas = [];
        $styleTrends = $trends['style_trends'] ?? [];

        if (!empty($styleTrends)) {
            $topStyles = array_slice(array_keys($styleTrends), 0, 3);

            $ideas[] = [
                'type' => 'growth_initiative',
                'category' => 'style_expansion',
                'priority' => 'high',
                'action' => 'Expand trending style categories',
                'description' => 'Double down on top trending styles: ' . implode(', ', $topStyles),
                'expected_impact' => 'Capture trend demand early',
                'timeframe' => 'immediate',
            ];

            if (count($styleTrends) > 5) {
                $ideas[] = [
                    'type' => 'growth_initiative',
                    'category' => 'style_testing',
                    'priority' => 'medium',
                    'action' => 'Test emerging micro-trends',
                    'description' => 'Create small test batches for emerging styles',
                    'expected_impact' => 'Identify next big trends early',
                    'timeframe' => '1-2 weeks',
                ];
            }
        }

        return $ideas;
    }

    protected function generateSeasonalGrowthIdeas(array $trends): array
    {
        $ideas = [];
        $seasonalTrends = $trends['seasonal_trends'] ?? [];
        $currentSeason = $seasonalTrends['current_season'] ?? 'spring';

        $seasonalItems = $seasonalTrends['seasonal_items'] ?? [];

        if (!empty($seasonalItems)) {
            $ideas[] = [
                'type' => 'growth_initiative',
                'category' => 'seasonal',
                'priority' => 'high',
                'action' => "Launch {$currentSeason} collection",
                'description' => 'Push seasonal items: ' . implode(', ', $seasonalItems),
                'expected_impact' => 'Capture seasonal demand',
                'timeframe' => 'immediate',
            ];
        }

        $nextSeason = $this->getNextSeason($currentSeason);
        $ideas[] = [
            'type' => 'growth_initiative',
            'category' => 'seasonal_planning',
            'priority' => 'medium',
            'action' => "Plan {$nextSeason} collection",
            'description' => 'Start development for next season',
            'expected_impact' => 'Be first to market with next season trends',
            'timeframe' => '4-6 weeks',
        ];

        return $ideas;
    }

    protected function generateProductExpansionIdeas(array $trends): array
    {
        $ideas = [];
        $colorTrends = $trends['color_trends'] ?? [];
        $materialTrends = $trends['material_trends'] ?? [];

        if (!empty($colorTrends) && count($colorTrends) > 2) {
            $topColors = array_slice(array_keys($colorTrends), 0, 3);
            $ideas[] = [
                'type' => 'growth_initiative',
                'category' => 'product_variants',
                'priority' => 'medium',
                'action' => 'Add trending color variants',
                'description' => 'Expand SKUs with top colors: ' . implode(', ', $topColors),
                'expected_impact' => 'Increase product appeal and AOV',
                'timeframe' => '1-2 weeks',
            ];
        }

        if (!empty($materialTrends)) {
            $topMaterials = array_slice(array_keys($materialTrends), 0, 2);
            $ideas[] = [
                'type' => 'growth_initiative',
                'category' => 'materials',
                'priority' => 'low',
                'action' => 'Test new materials',
                'description' => 'Experiment with: ' . implode(', ', $topMaterials),
                'expected_impact' => 'Differentiate from competitors',
                'timeframe' => '4-8 weeks',
            ];
        }

        return $ideas;
    }

    protected function generateChannelExpansionIdeas(array $trends): array
    {
        $ideas = [];

        $ideas[] = [
            'type' => 'growth_initiative',
            'category' => 'social_channels',
            'priority' => 'high',
            'action' => 'Expand TikTok presence',
            'description' => 'Increase TikTok content frequency and engage with trends',
            'expected_impact' => 'Tap into Gen Z and millennial audiences',
            'timeframe' => 'immediate',
        ];

        $ideas[] = [
            'type' => 'growth_initiative',
            'category' => 'social_channels',
            'priority' => 'high',
            'action' => 'Leverage Instagram Reels',
            'description' => 'Create educational and entertaining Reels content',
            'expected_impact' => 'Boost organic reach and engagement',
            'timeframe' => 'immediate',
        ];

        $ideas[] = [
            'type' => 'growth_initiative',
            'category' => 'retention',
            'priority' => 'medium',
            'action' => 'Implement WhatsApp marketing',
            'description' => 'Use WhatsApp for order updates, exclusive offers, and customer support',
            'expected_impact' => 'Increase LTV and repeat purchases',
            'timeframe' => '2-3 weeks',
        ];

        $ideas[] = [
            'type' => 'growth_initiative',
            'category' => 'marketplaces',
            'priority' => 'low',
            'action' => 'Expand to additional marketplaces',
            'description' => 'Consider Amazon, eBay, Etsy for additional reach',
            'expected_impact' => 'Access new customer segments',
            'timeframe' => '2-3 months',
        ];

        return $ideas;
    }

    protected function getNextSeason(string $currentSeason): string
    {
        $seasons = ['winter', 'spring', 'summer', 'autumn'];
        $currentIndex = array_search($currentSeason, $seasons);
        $nextIndex = ($currentIndex + 1) % count($seasons);
        return $seasons[$nextIndex];
    }

    public function getGrowthOpportunities(): array
    {
        $trends = $this->trendMetrics->collect();

        return [
            'trending_styles' => array_slice(array_keys($trends['style_trends'] ?? []), 0, 5),
            'trending_colors' => array_slice(array_keys($trends['color_trends'] ?? []), 0, 5),
            'trending_materials' => array_slice(array_keys($trends['material_trends'] ?? []), 0, 5),
            'current_season' => $trends['seasonal_trends']['current_season'] ?? 'spring',
            'seasonal_items' => $trends['seasonal_trends']['seasonal_items'] ?? [],
        ];
    }

    public function createGrowthPlan(string $timeframe = '90_days'): array
    {
        $ideas = $this->generateGrowthIdeas();

        $plan = [
            'plan_id' => uniqid('growth_plan_', true),
            'timeframe' => $timeframe,
            'created_at' => now()->toDateTimeString(),
            'phases' => [
                'immediate' => [],
                'short_term' => [],
                'long_term' => [],
            ],
        ];

        foreach ($ideas as $idea) {
            $ideaTimeframe = $idea['timeframe'] ?? 'short_term';

            if ($ideaTimeframe === 'immediate') {
                $plan['phases']['immediate'][] = $idea;
            } elseif ($ideaTimeframe === '1-2 weeks' || $ideaTimeframe === '2-3 weeks') {
                $plan['phases']['short_term'][] = $idea;
            } else {
                $plan['phases']['long_term'][] = $idea;
            }
        }

        Cache::put('ceo:growth_plan', $plan, 86400 * 7);

        Log::info('[GrowthEngine] Growth plan created', ['plan_id' => $plan['plan_id']]);

        return $plan;
    }

    public function getCurrentGrowthPlan(): ?array
    {
        return Cache::get('ceo:growth_plan');
    }

    public function getDashboardData(): array
    {
        return [
            'growth_ideas' => $this->generateGrowthIdeas(),
            'opportunities' => $this->getGrowthOpportunities(),
            'current_plan' => $this->getCurrentGrowthPlan(),
        ];
    }
}
