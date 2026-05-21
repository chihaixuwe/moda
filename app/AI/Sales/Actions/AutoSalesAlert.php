<?php

namespace App\AI\Sales\Actions;

use App\Services\AI\AIService;

class AutoSalesAlert extends AIService
{
    public function execute(array $payload = []): array
    {
        return [
            'action' => 'auto_sales_alert',
            'status' => 'created',
            'payload' => $payload,
        ];
    }
}
