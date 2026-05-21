<?php

namespace App\AI\Inventory\Reports;

class InventoryDailyReport
{
    public function generate(): array
    {
        return [
            'title' => '库存日报',
            'summary' => '库存分析与补货建议已生成。',
        ];
    }
}
