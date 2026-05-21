<?php

namespace App\AI\Sales\Analyzers;

use App\Services\AI\AIService;

class SalesHealthAnalyzer extends AIService
{
    public function analyze(): array
    {
        return [
            'ai_role' => 'AI 销售经理',
            'title' => '销售动向',
            'message' => '正在分析最近门店销售趋势与热销品类。',
            'severity' => 'info',
        ];
    }
}
