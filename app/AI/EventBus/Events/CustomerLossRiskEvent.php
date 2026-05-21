<?php

namespace App\AI\EventBus\Events;

use App\AI\EventBus\AIEvent;

class CustomerLossRiskEvent extends AIEvent
{
    public function __construct(array $payload, ?int $tenantId = null)
    {
        parent::__construct(
            'customer.loss_risk',
            $payload,
            $tenantId,
            self::PRIORITY_MEDIUM
        );
    }

    public function getCustomerId(): ?int
    {
        return $this->get('customer_id');
    }

    public function getCustomerName(): ?string
    {
        return $this->get('customer_name');
    }

    public function getDaysSinceLastOrder(): ?int
    {
        return $this->get('days_since_last_order');
    }

    public function getRiskLevel(): ?string
    {
        return $this->get('risk_level');
    }

    public function getHistoricalOrderCount(): ?int
    {
        return $this->get('historical_order_count');
    }

    public function getHistoricalTotalSpent(): ?float
    {
        return $this->get('historical_total_spent');
    }
}
