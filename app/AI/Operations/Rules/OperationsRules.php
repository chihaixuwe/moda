<?php

namespace App\AI\Operations\Rules;

class OperationsRules
{
    public static function getRules(): array
    {
        return [
            'forecast' => '运营预测',
            'efficiency' => '运营效率',
            'alert_coordination' => '跨部门协同提醒',
        ];
    }
}
