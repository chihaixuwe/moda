<?php

namespace App\AI\Operations\Analyzers;

use App\Services\AI\AIService;

class ForecastAnalyzer extends AIService
{
    public function analyze(): array
    {
        return [
            'ai_role' => 'AI 预测主管',
            'title' => '销量预测',
            'message' => '正在分析未来销量趋势与爆款预测。',
            'severity' => 'info',
            'data' => [
                'next_week_sales' => 0,
                'hot_colors' => [],
                'top_sku' => null,
            ],
        ];
    }
}
