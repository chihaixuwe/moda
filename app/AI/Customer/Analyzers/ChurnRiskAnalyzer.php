<?php

namespace App\AI\Customer\Analyzers;

use App\Services\AI\AIService;

class ChurnRiskAnalyzer extends AIService
{
    public function analyze(): array
    {
        return [
            'metric' => 'churn_risk',
            'value' => 'medium',
            'notes' => '客户流失风险分析完成。',
        ];
    }
}
