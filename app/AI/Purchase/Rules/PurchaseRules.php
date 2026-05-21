<?php

namespace App\AI\Purchase\Rules;

class PurchaseRules
{
    public static function getRules(): array
    {
        return [
            'supplier_price_change' => '供应商价格变动',
            'order_timing' => '自动补货时机',
            'cost_optimization' => '成本优化建议',
        ];
    }
}
