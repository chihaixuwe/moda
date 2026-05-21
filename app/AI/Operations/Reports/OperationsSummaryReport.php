<?php

namespace App\AI\Operations\Reports;

class OperationsSummaryReport
{
    public function generate(): array
    {
        return [
            'title' => '运营汇总报告',
            'summary' => '跨部门运营洞察与自动执行建议。',
        ];
    }
}
