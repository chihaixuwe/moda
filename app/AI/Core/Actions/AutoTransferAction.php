<?php

namespace App\AI\Core\Actions;

use App\Models\Transfer;
use Carbon\Carbon;

class AutoTransferAction extends BaseAIAction
{
    public function canExecute(): bool
    {
        if (!$this->decision) {
            return false;
        }

        if (!$this->decision->canAutoExecute()) {
            return false;
        }

        $meta = $this->decision->getMeta();
        return isset($meta['from_warehouse_id']) && isset($meta['to_warehouse_id']) && isset($meta['items']);
    }

    public function execute(): array
    {
        $meta = $this->decision->getMeta();
        $fromWarehouseId = $meta['from_warehouse_id'];
        $toWarehouseId = $meta['to_warehouse_id'];
        $items = $meta['items'] ?? [];
        $notes = $meta['notes'] ?? 'AI 自动调仓建议';

        $transfer = Transfer::create([
            'tenant_id' => $this->tenantId,
            'from_warehouse_id' => $fromWarehouseId,
            'to_warehouse_id' => $toWarehouseId,
            'status' => 'draft',
            'details' => $items,
            'ai_generated' => true,
            'notes' => $notes,
        ]);

        return [
            'action' => 'auto_transfer',
            'transfer_id' => $transfer->id,
            'from_warehouse_id' => $fromWarehouseId,
            'to_warehouse_id' => $toWarehouseId,
            'item_count' => count($items),
            'message' => '已自动创建调仓单',
        ];
    }
}
