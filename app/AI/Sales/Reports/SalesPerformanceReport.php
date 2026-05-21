<?php

namespace App\AI\Sales\Reports;

class SalesPerformanceReport
{
    public function generate(): array
    {
        return [
            'title' => '销售绩效报告',
            'summary' => '门店排行、员工绩效和客户复购分析。',
        ];
    }
}
