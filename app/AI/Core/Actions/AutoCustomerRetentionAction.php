<?php

namespace App\AI\Core\Actions;

use App\Models\AIAlert;
use App\Models\Message;
use Carbon\Carbon;

class AutoCustomerRetentionAction extends BaseAIAction
{
    public function canExecute(): bool
    {
        if (!$this->decision) {
            return false;
        }

        $meta = $this->decision->getMeta();
        return isset($meta['customer_id']);
    }

    public function execute(): array
    {
        $meta = $this->decision->getMeta();
        $customerId = $meta['customer_id'] ?? null;
        $customerName = $meta['customer_name'] ?? '客户';
        $retentionType = $meta['retention_type'] ?? 'follow_up';
        $message = $this->decision->getReason();

        $alert = AIAlert::create([
            'tenant_id' => $this->tenantId,
            'title' => '客户维护提醒',
            'message' => "{$customerName}：{$message}",
            'severity' => 'warning',
            'meta' => array_merge($meta, [
                'decision' => $this->decision->toArray(),
            ]),
        ]);

        return [
            'action' => 'auto_customer_retention',
            'alert_id' => $alert->id,
            'customer_id' => $customerId,
            'customer_name' => $customerName,
            'retention_type' => $retentionType,
            'message' => $message,
            'created_at' => Carbon::now()->toDateTimeString(),
        ];
    }
}
