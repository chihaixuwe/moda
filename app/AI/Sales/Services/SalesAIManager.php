<?php

namespace App\AI\Sales\Services;

use App\AI\Core\BaseAIManager;
use App\Models\AIAlert;
use App\Models\AIPrediction;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\Schema;

class SalesAIManager extends BaseAIManager
{
    public function analyze(): array
    {
        $alerts = [];
        $lowPerformanceCount = 0;
        $returnCount = 0;

        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'order_date')) {
            $recentSales = Sale::where('order_date', '>=', now()->subDays(30)->toDateString())->get();
            $lowPerformanceCount = $recentSales->where('total', '<', 100)->count();

            if ($lowPerformanceCount > 0) {
                $alerts[] = "{$lowPerformanceCount} 笔订单表现异常，建议对员工绩效和门店活动进行排查。";
            }
        }

        if (Schema::hasTable('sale_items') && Schema::hasColumn('sale_items', 'returned')) {
            $returnCount = SaleItem::where('returned', '>', 0)->count();

            if ($returnCount > 0) {
                $alerts[] = "发现 {$returnCount} 件退货商品，可能存在商品滞销或尺码问题。";
            }
        }

        $message = count($alerts) > 0
            ? implode(' ', $alerts)
            : '门店销售稳定，暂无异常。';

        AIAlert::create([
            'tenant_id' => null,
            'title' => '门店销售异常监测',
            'message' => $message,
            'severity' => count($alerts) > 0 ? 'warning' : 'info',
            'meta' => [
                'low_performance_orders' => $lowPerformanceCount,
                'returned_items' => $returnCount,
            ],
        ]);

        AIPrediction::create([
            'tenant_id' => null,
            'category' => 'sales',
            'title' => '销售趋势预测',
            'data' => [
                'low_performance_orders' => $lowPerformanceCount,
                'returns' => $returnCount,
                'prediction' => $returnCount > 0 ? '退货率上升' : '销售稳定',
            ],
        ]);

        return [
            'department' => 'Sales AI',
            'top_products' => [],
            'low_conversion' => $lowPerformanceCount > 0 ? true : false,
            'store_performance' => $lowPerformanceCount,
            'sales_forecast' => $returnCount > 0 ? 'pressure' : 'stable',
            'message' => $message,
        ];
    }

    public function actions(): array
    {
        return [
            'top_products_analysis',
            'low_conversion_detection',
            'store_performance_monitoring',
            'sales_forecast',
        ];
    }

    public function report(): array
    {
        return [
            'summary' => '销售 AI 已完成门店与趋势分析',
            'generated_at' => now(),
        ];
    }

    public function executeActions(array $analysis = []): array
    {
        $actions = [];

        if (! empty($analysis['low_conversion'])) {
            $actions[] = 'low_conversion_detection';
            $actions[] = 'store_performance_monitoring';
            $actions[] = 'top_products_analysis';
        }

        return $actions;
    }
}
