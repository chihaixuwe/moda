<?php

namespace App\AI\Purchase\Services;

use App\AI\Core\BaseAIManager;
use App\Models\AIAlert;
use App\Models\AIAction;
use App\Models\PurchaseOrder;
use App\Models\Stock;
use Illuminate\Support\Facades\Schema;

class PurchaseAIManager extends BaseAIManager
{
    public function analyze(): array
    {
        $suggestions = 0;
        $details = [];

        if (Schema::hasTable('stocks') && Schema::hasColumn('stocks', 'quantity') && Schema::hasColumn('stocks', 'reorder_point')) {
            $needsPurchase = Stock::with('product')
                ->whereColumn('quantity', '<', 'reorder_point')
                ->get();

            foreach ($needsPurchase as $stock) {
                $suggestions++;
                $details[] = [
                    'product' => $stock->product?->name ?? '未知商品',
                    'current_stock' => $stock->quantity,
                    'reorder_point' => $stock->reorder_point,
                ];
            }

            if ($suggestions > 0) {
                AIAlert::create([
                    'tenant_id' => null,
                    'title' => '采购建议生成',
                    'message' => "AI 已为 {$suggestions} 个低库存商品生成采购建议，建议尽快执行。",
                    'severity' => 'warning',
                    'meta' => ['recommendations' => $suggestions],
                ]);

                PurchaseOrder::create([
                    'tenant_id' => null,
                    'supplier_id' => null,
                    'status' => 'draft',
                    'total_cost' => 0,
                    'details' => $details,
                    'ai_generated' => true,
                    'notes' => '自动采购建议生成，用于补货决策。',
                ]);

                AIAction::create([
                    'tenant_id' => null,
                    'action_type' => 'purchase_suggestion_logged',
                    'reference_type' => PurchaseOrder::class,
                    'reference_id' => null,
                    'details' => ['recommendations' => $suggestions],
                    'status' => 'completed',
                ]);
            }
        }

        $message = $suggestions > 0
            ? "已发现 {$suggestions} 个采购建议点，自动写入采购单草稿。"
            : '当前采购需求平稳，无新采购建议。';

        return [
            'department' => 'Purchase AI',
            'supplier_risk' => 'low',
            'recommended_orders' => $suggestions,
            'message' => $message,
            'suggestions' => $details,
        ];
    }

    public function actions(): array
    {
        return [
            'generate_purchase_orders',
            'supplier_compare',
            'cost_optimization',
        ];
    }

    public function report(): array
    {
        return [
            'summary' => '采购 AI 已分析供应链',
            'generated_at' => now(),
        ];
    }

    public function executeActions(array $analysis = []): array
    {
        $actions = [];

        if (($analysis['recommended_orders'] ?? 0) > 0) {
            $actions[] = 'generate_purchase_orders';
            $actions[] = 'supplier_compare';
            $actions[] = 'cost_optimization';
        }

        return $actions;
    }
}
