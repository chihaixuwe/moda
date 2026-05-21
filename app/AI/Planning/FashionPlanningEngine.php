<?php

namespace App\AI\Planning;

class FashionPlanningEngine
{
    protected RecommendationPlanner $recommendationPlanner;
    protected TrendForecastPlanner $trendPlanner;
    protected InventoryPlanningEngine $inventoryPlanner;

    public function __construct(
        RecommendationPlanner $recommendationPlanner,
        TrendForecastPlanner $trendPlanner,
        InventoryPlanningEngine $inventoryPlanner
    ) {
        $this->recommendationPlanner = $recommendationPlanner;
        $this->trendPlanner = $trendPlanner;
        $this->inventoryPlanner = $inventoryPlanner;
    }

    public function plan(array $context): array
    {
        $recommendationPlan = $this->recommendationPlanner->plan($context);
        $trendPlan = $this->trendPlanner->plan($context);
        $inventoryPlan = $this->inventoryPlanner->plan($context);

        return [
            'recommendation_plan' => $recommendationPlan,
            'trend_plan' => $trendPlan,
            'inventory_plan' => $inventoryPlan,
            'strategy' => [
                'coordinated' => true,
                'alignment' => 'fashion_intelligence',
                'timestamp' => now()->toDateTimeString(),
            ],
        ];
    }
}
