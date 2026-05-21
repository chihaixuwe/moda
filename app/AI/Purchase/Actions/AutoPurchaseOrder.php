<?php

namespace App\AI\Purchase\Actions;

use App\Services\AI\AIService;

class AutoPurchaseOrder extends AIService
{
    public function execute(array $payload = []): array
    {
        return [
            'action' => 'auto_purchase_order',
            'status' => 'queued',
            'payload' => $payload,
        ];
    }
}
