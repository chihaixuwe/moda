<?php

namespace App\AI\Customer\Rules;

class CustomerRules
{
    public static function getRules(): array
    {
        return [
            'churn_risk' => '客户流失风险',
            'repurchase' => '复购分析',
            'loyalty' => '客户忠诚度评估',
        ];
    }
}
