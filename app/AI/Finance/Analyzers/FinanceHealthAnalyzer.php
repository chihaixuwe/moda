<?php

namespace App\AI\Finance\Analyzers;

use App\Services\AI\AIService;

class FinanceHealthAnalyzer extends AIService
{
    public function analyze(): array
    {
        return [
            'ai_role' => 'AI 财务主管',
            'title' => '财务概览',
            'message' => '正在分析收入、毛利与现金流健康状况。',
            'severity' => 'info',
        ];
    }
}
