<?php

namespace App\AI\Memory;

use App\Models\AIMemory;

class MemoryManager
{
    public function store(string $department, string $category, array $value = [], string $summary = null, string $source = null, ?int $tenantId = null): AIMemory
    {
        return AIMemory::create([
            'tenant_id' => $tenantId,
            'department' => $department,
            'category' => $category,
            'memory_key' => $summary ? substr($summary, 0, 128) : null,
            'value' => $value,
            'summary' => $summary,
            'source' => $source,
        ]);
    }

    public function recall(string $department, string $category): array
    {
        return AIMemory::where('department', $department)
            ->where('category', $category)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->toArray();
    }
}
