<?php

namespace App\AI\Inventory\Analyzers;

use App\Models\Product;
use App\Services\AI\AIService;

class InventoryHealthAnalyzer extends AIService
{
    public function analyze(): array
    {
        $lowStockProducts = 0;

        if (class_exists(Product::class)) {
            $lowStockProducts = Product::where('stock', '<', 10)->count();
        }

        return [
            'ai_role' => 'AI 库存经理',
            'title' => '库存预警',
            'message' => "{$lowStockProducts} 个商品库存不足",
            'severity' => 'warning',
        ];
    }
}
