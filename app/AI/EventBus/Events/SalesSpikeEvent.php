<?php

namespace App\AI\EventBus\Events;

use App\AI\EventBus\AIEvent;

class SalesSpikeEvent extends AIEvent
{
    public function __construct(array $payload, ?int $tenantId = null)
    {
        parent::__construct(
            'sales.spike',
            $payload,
            $tenantId,
            self::PRIORITY_HIGH
        );
    }

    public function getRevenue(): ?float
    {
        return $this->get('revenue');
    }

    public function getIncreasePercent(): ?float
    {
        return $this->get('increase_percent');
    }

    public function getOrderCount(): ?int
    {
        return $this->get('order_count');
    }

    public function getPeriod(): ?string
    {
        return $this->get('period');
    }

    public function getComparisonPeriod(): ?string
    {
        return $this->get('comparison_period');
    }

    public function getTopProducts(): ?array
    {
        return $this->get('top_products');
    }
}
