<?php

namespace App\AI\Purchase\Reports;

class PurchaseSummaryReport
{
    public function generate(): array
    {
        return [
            'title' => '采购汇总报告',
            'summary' => '采购成本、供应商价格和订单建议。',
        ];
    }
}
