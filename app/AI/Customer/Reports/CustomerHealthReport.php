<?php

namespace App\AI\Customer\Reports;

class CustomerHealthReport
{
    public function generate(): array
    {
        return [
            'title' => '客户健康度报告',
            'summary' => '客户复购与流失预警已整理。',
        ];
    }
}
