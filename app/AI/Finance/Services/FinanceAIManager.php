<?php

namespace App\AI\Finance\Services;

use App\AI\Core\BaseAIManager;
use App\Models\AIAlert;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\Schema;

class FinanceAIManager extends BaseAIManager
{
    public function analyze(): array
    {
        $todayRevenue = 0;
        $negativeMarginOrders = 0;
        $refundRisk = 0;

        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'order_date')) {
            $todayRevenue = Sale::whereDate('order_date', now()->toDateString())->sum('total');
        }

        if (Schema::hasTable('sale_items') && Schema::hasColumn('sale_items', 'unit_price') && Schema::hasTable('products') && Schema::hasColumn('products', 'cost')) {
            $negativeMarginOrders = SaleItem::join('products', 'sale_items.product_id', '=', 'products.id')
                ->whereColumn('sale_items.unit_price', '<', 'products.cost')
                ->count();
        }

        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'refund_amount')) {
            $refundRisk = Sale::where('refund_amount', '>', 0)->count();
        }

        $message = [];

        if ($negativeMarginOrders > 0) {
            $message[] = "发现 {$negativeMarginOrders} 笔商品存在毛利异常，可能出现亏损销售。";
        }

        if ($refundRisk > 0) {
            $message[] = "已有 {$refundRisk} 笔订单发生退款，建议尽快排查退货原因。";
        }

        if (empty($message)) {
            $message[] = '财务状况稳定，未发现明显异常。';
        }

        $messageText = implode(' ', $message);

        AIAlert::create([
            'tenant_id' => null,
            'title' => '财务预警',
            'message' => $messageText,
            'severity' => ($negativeMarginOrders || $refundRisk) ? 'warning' : 'info',
            'meta' => [
                'today_revenue' => $todayRevenue,
                'negative_margin_orders' => $negativeMarginOrders,
                'refund_orders' => $refundRisk,
            ],
        ]);

        return [
            'department' => 'Finance AI',
            'profit_prediction' => $negativeMarginOrders > 0 ? 'decline' : 'stable',
            'cashflow' => $todayRevenue,
            'expense_detection' => $negativeMarginOrders,
            'refund_analysis' => $refundRisk,
            'message' => $messageText,
        ];
    }

    public function actions(): array
    {
        return [
            'cashflow_monitoring',
            'profit_prediction',
            'expense_detection',
            'refund_analysis',
        ];
    }

    public function report(): array
    {
        return [
            'summary' => '财务 AI 已完成风险扫描',
            'generated_at' => now(),
        ];
    }

    public function executeActions(array $analysis = []): array
    {
        $actions = [];

        if (($analysis['refund_analysis'] ?? 0) > 0 || ($analysis['expense_detection'] ?? 0) > 0) {
            $actions[] = 'cashflow_monitoring';
            $actions[] = 'expense_detection';
            $actions[] = 'refund_analysis';
        }

        return $actions;
    }
}
