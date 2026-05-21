<?php

namespace App\AI\Core\Actions;

use App\Models\AIAlert;
use Carbon\Carbon;

class AutoFinanceAlertAction extends BaseAIAction
{
    public function canExecute(): bool
    {
        if (!$this->decision) {
            return false;
        }

        if (!$this->decision->requiresAction()) {
            return false;
        }

        return true;
    }

    public function execute(): array
    {
        $meta = $this->decision->getMeta();
        $alertType = $meta['alert_type'] ?? 'finance_warning';
        $title = $meta['title'] ?? '财务预警';
        $message = $this->decision->getReason();

        $severity = match ($this->decision->getRiskLevel()) {
            'critical' => 'danger',
            'high' => 'warning',
            default => 'info',
        };

        $alert = AIAlert::create([
            'tenant_id' => $this->tenantId,
            'title' => $title,
            'message' => $message,
            'severity' => $severity,
            'meta' => array_merge($meta, [
                'decision' => $this->decision->toArray(),
            ]),
        ]);

        return [
            'action' => 'auto_finance_alert',
            'alert_id' => $alert->id,
            'alert_type' => $alertType,
            'severity' => $severity,
            'message' => $message,
            'sent_at' => Carbon::now()->toDateTimeString(),
        ];
    }
}
