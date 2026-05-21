<?php

namespace App\AI\Finance\Actions;

use App\Services\AI\AIService;

class NotifyFinanceRisk extends AIService
{
    public function execute(array $payload = []): array
    {
        return [
            'action' => 'notify_finance_risk',
            'status' => 'prepared',
            'payload' => $payload,
        ];
    }
}
