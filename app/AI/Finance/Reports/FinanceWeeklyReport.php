<?php

namespace App\AI\Finance\Reports;

class FinanceWeeklyReport
{
    public function generate(): array
    {
        return [
            'title' => '财务周报',
            'summary' => '利润、现金流和风险提醒汇总。',
        ];
    }
}
