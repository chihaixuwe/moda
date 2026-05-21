<?php

namespace App\AI\Inventory\Rules;

class InventoryRules
{
    public static function getRules(): array
    {
        return [
            'low_stock' => '库存低于安全库存',
            'sales_rising' => '销量上涨',
            'warehouse_imbalance' => '仓库不平衡',
        ];
    }
}
