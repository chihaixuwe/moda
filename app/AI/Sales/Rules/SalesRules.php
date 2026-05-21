<?php

namespace App\AI\Sales\Rules;

class SalesRules
{
    public static function getRules(): array
    {
        return [
            'store_rank' => '门店销售排行',
            'conversion_drop' => '低转化分析',
            'return_rate' => '高退货率监测',
        ];
    }
}
