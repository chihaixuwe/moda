<?php

namespace App\AI\Governance;

use Illuminate\Support\Facades\Log;

class DecisionAuditTrail
{
    protected array $entries = [];

    public function recordDecision(array $decision, array $outcome): void
    {
        $this->entries[] = [
            'decision' => $decision,
            'outcome' => $outcome,
            'recorded_at' => now()->toDateTimeString(),
        ];

        Log::info('[DecisionAuditTrail] Decision recorded', [
            'decision_type' => $decision['type'] ?? 'unknown',
            'approved' => $outcome['approved'] ?? false,
        ]);
    }

    public function getEntries(): array
    {
        return $this->entries;
    }

    public function getSummary(): array
    {
        $approved = count(array_filter($this->entries, fn($entry) => $entry['outcome']['approved'] ?? false));
        $total = count($this->entries);

        return [
            'total_decisions' => $total,
            'approved' => $approved,
            'approval_rate' => $total ? $approved / $total : 0.0,
            'last_recorded' => end($this->entries)['recorded_at'] ?? null,
        ];
    }
}
