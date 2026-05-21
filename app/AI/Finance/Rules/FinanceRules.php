<?php

namespace App\AI\Finance\Rules;

class FinanceRules
{
    public static function getRules(): array
    {
        return [
            'profit_decline' => '利润下降',
            'cash_flow_alert' => '现金流警戒',
            'order_anomaly' => '异常订单检测',
        ];
    }
}
