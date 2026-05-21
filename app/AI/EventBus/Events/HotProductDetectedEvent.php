<?php

namespace App\AI\EventBus\Events;

use App\AI\EventBus\AIEvent;

class HotProductDetectedEvent extends AIEvent
{
    public function __construct(array $payload, ?int $tenantId = null)
    {
        parent::__construct(
            'sales.hot_product',
            $payload,
            $tenantId,
            self::PRIORITY_HIGH
        );
    }

    public function getProductId(): ?int
    {
        return $this->get('product_id');
    }

    public function getProductName(): ?string
    {
        return $this->get('product_name');
    }

    public function getSalesIncrease(): ?float
    {
        return $this->get('sales_increase_percent');
    }

    public function getUnitsSold(): ?int
    {
        return $this->get('units_sold');
    }

    public function getDays(): ?int
    {
        return $this->get('days');
    }
}
