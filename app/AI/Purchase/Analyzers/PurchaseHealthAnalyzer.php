<?php

namespace App\AI\Purchase\Analyzers;

use App\Services\AI\AIService;

class PurchaseHealthAnalyzer extends AIService
{
    public function analyze(): array
    {
        return [
            'ai_role' => 'AI 采购主管',
            'title' => '采购建议',
            'message' => '正在生成补货清单并评估供货周期。',
            'severity' => 'info',
        ];
    }
}
