<?php

namespace App\AI\CEO;

use App\AI\Metrics\ConversionMetrics;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class RevenueOptimizer
{
    protected ConversionMetrics $conversionMetrics;

    public function __construct(ConversionMetrics $conversionMetrics)
    {
        $this->conversionMetrics = $conversionMetrics;
    }

    public function generateOptimizations(): array
    {
        $metrics = $this->conversionMetrics->collect();
        $optimizations = [];

        $ctrOptimization = $this->optimizeCTR($metrics);
        if ($ctrOptimization) {
            $optimizations[] = $ctrOptimization;
        }

        $cvrOptimization = $this->optimizeCVR($metrics);
        if ($cvrOptimization) {
            $optimizations[] = $cvrOptimization;
        }

        $priceOptimization = $this->optimizePricing($metrics);
        if ($priceOptimization) {
            $optimizations[] = $priceOptimization;
        }

        $adOptimization = $this->optimizeAdSpend($metrics);
        if ($adOptimization) {
            $optimizations[] = $adOptimization;
        }

        $upsellOptimization = $this->optimizeUpsell($metrics);
        if ($upsellOptimization) {
            $optimizations[] = $upsellOptimization;
        }

        return $optimizations;
    }

    protected function optimizeCTR(array $metrics): ?array
    {
        $ctr = $metrics['ctr'] ?? 0;

        if ($ctr < 0.05) {
            return [
                'type' => 'revenue_optimization',
                'category' => 'ctr',
                'priority' => 'high',
                'action' => 'Optimize creative content and ad copy',
                'description' => 'CTR is below 5% - test different creatives, headlines, and calls-to-action',
                'expected_impact' => 'Increase CTR by 2-5%',
                'estimated_revenue_gain' => $this->calculateRevenueGain($metrics, 'ctr', 0.02),
            ];
        } elseif ($ctr > 0.1) {
            return [
                'type' => 'revenue_optimization',
                'category' => 'ctr',
                'priority' => 'medium',
                'action' => 'Scale winning creatives',
                'description' => 'CTR is excellent - increase budget on top-performing campaigns',
                'expected_impact' => 'Maintain high CTR while scaling',
                'estimated_revenue_gain' => $this->calculateRevenueGain($metrics, 'scale', 0.2),
            ];
        }

        return null;
    }

    protected function optimizeCVR(array $metrics): ?array
    {
        $cvr = $metrics['cvr'] ?? 0;

        if ($cvr < 0.02) {
            return [
                'type' => 'revenue_optimization',
                'category' => 'cvr',
                'priority' => 'high',
                'action' => 'Optimize landing page and checkout flow',
                'description' => 'CVR is below 2% - improve page load speed, simplify checkout, add social proof',
                'expected_impact' => 'Increase CVR by 1-3%',
                'estimated_revenue_gain' => $this->calculateRevenueGain($metrics, 'cvr', 0.01),
            ];
        }

        return null;
    }

    protected function optimizePricing(array $metrics): ?array
    {
        $aov = $metrics['avg_order_value'] ?? 0;
        $cvr = $metrics['cvr'] ?? 0;

        if ($cvr > 0.05 && $aov < 100) {
            return [
                'type' => 'revenue_optimization',
                'category' => 'pricing',
                'priority' => 'medium',
                'action' => 'Test price increases',
                'description' => 'Conversion is strong - consider modest price increases (5-10%)',
                'expected_impact' => 'Increase AOV while maintaining CVR',
                'estimated_revenue_gain' => $aov * 0.05,
            ];
        }

        return null;
    }

    protected function optimizeAdSpend(array $metrics): ?array
    {
        $roi = $metrics['roi'] ?? 1;

        if ($roi > 3) {
            return [
                'type' => 'revenue_optimization',
                'category' => 'ad_spend',
                'priority' => 'high',
                'action' => 'Increase ad budget',
                'description' => 'ROI is very strong - scale ad spend by 20-50%',
                'expected_impact' => 'Scale revenue while maintaining strong ROI',
                'estimated_revenue_gain' => $this->calculateRevenueGain($metrics, 'budget', 0.3),
            ];
        } elseif ($roi < 1.5) {
            return [
                'type' => 'revenue_optimization',
                'category' => 'ad_spend',
                'priority' => 'high',
                'action' => 'Optimize or pause underperforming campaigns',
                'description' => 'ROI is marginal - identify and pause poor performers',
                'expected_impact' => 'Improve overall ROI by cutting waste',
                'estimated_revenue_gain' => 'Cost savings rather than revenue gain',
            ];
        }

        return null;
    }

    protected function optimizeUpsell(array $metrics): ?array
    {
        $aov = $metrics['avg_order_value'] ?? 0;
        $cvr = $metrics['cvr'] ?? 0;

        if ($cvr > 0.03 && $aov < 150) {
            return [
                'type' => 'revenue_optimization',
                'category' => 'upsell',
                'priority' => 'medium',
                'action' => 'Implement upsell and cross-sell offers',
                'description' => 'Add product bundles, frequently bought together, and post-purchase offers',
                'expected_impact' => 'Increase AOV by 10-20%',
                'estimated_revenue_gain' => $aov * 0.15,
            ];
        }

        return null;
    }

    protected function calculateRevenueGain(array $metrics, string $type, float $improvement): float|string
    {
        $currentRevenue = $metrics['total_revenue'] ?? 0;
        $currentCtr = $metrics['ctr'] ?? 0.05;
        $currentCvr = $metrics['cvr'] ?? 0.02;

        switch ($type) {
            case 'ctr':
                return $currentRevenue * ($improvement / max($currentCtr, 0.01));
            case 'cvr':
                return $currentRevenue * ($improvement / max($currentCvr, 0.01));
            case 'scale':
            case 'budget':
                return $currentRevenue * $improvement;
            default:
                return 'Calculating...';
        }
    }

    public function getPricingRecommendations(): array
    {
        $metrics = $this->conversionMetrics->collect();

        return [
            'current_aov' => $metrics['avg_order_value'] ?? 0,
            'price_sensitivity' => $this->calculatePriceSensitivity($metrics),
            'recommended_price_range' => $this->getRecommendedPriceRange($metrics),
            'elasticity_score' => $this->calculatePriceElasticity($metrics),
        ];
    }

    protected function calculatePriceSensitivity(array $metrics): string
    {
        $cvr = $metrics['cvr'] ?? 0.02;

        if ($cvr > 0.05) {
            return 'low';
        } elseif ($cvr > 0.02) {
            return 'medium';
        } else {
            return 'high';
        }
    }

    protected function getRecommendedPriceRange(array $metrics): array
    {
        $aov = $metrics['avg_order_value'] ?? 50;
        $sensitivity = $this->calculatePriceSensitivity($metrics);

        $multiplierLow = $sensitivity === 'low' ? 1.1 : ($sensitivity === 'medium' ? 1.05 : 0.95);
        $multiplierHigh = $sensitivity === 'low' ? 1.2 : ($sensitivity === 'medium' ? 1.1 : 1.0);

        return [
            'minimum' => round($aov * 0.9, 2),
            'recommended' => round($aov * $multiplierLow, 2),
            'maximum' => round($aov * $multiplierHigh, 2),
        ];
    }

    protected function calculatePriceElasticity(array $metrics): float
    {
        $cvr = $metrics['cvr'] ?? 0.02;
        $aov = $metrics['avg_order_value'] ?? 50;

        $elasticity = -0.5 + (1 / (1 + exp(-($cvr - 0.03) * 100)));

        return round($elasticity, 2);
    }

    public function getDashboardData(): array
    {
        return [
            'optimizations' => $this->generateOptimizations(),
            'pricing_recommendations' => $this->getPricingRecommendations(),
        ];
    }
}
