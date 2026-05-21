<?php

namespace App\AI\Core\Memory;

use App\Models\AIDecision;

class AIDecisionMemory
{
    protected array $decisions = [];

    public function recordDecision(string $aiRole, string $decisionType, array $payload, ?int $tenantId = null): AIDecision
    {
        $decision = AIDecision::create([
            'tenant_id' => $tenantId,
            'ai_role' => $aiRole,
            'decision_type' => $decisionType,
            'payload' => $payload,
            'status' => 'pending',
            'approved' => null,
            'approved_at' => null,
        ]);

        $this->decisions[$decision->id] = $decision->toArray();

        return $decision;
    }

    public function approveDecision(int $decisionId, ?int $tenantId = null): AIDecision
    {
        $decision = AIDecision::find($decisionId);
        if (! $decision) {
            throw new \Exception("Decision {$decisionId} not found.");
        }

        $decision->update([
            'approved' => true,
            'approved_at' => now(),
            'status' => 'approved',
        ]);

        return $decision;
    }

    public function rejectDecision(int $decisionId, ?int $tenantId = null): AIDecision
    {
        $decision = AIDecision::find($decisionId);
        if (! $decision) {
            throw new \Exception("Decision {$decisionId} not found.");
        }

        $decision->update([
            'approved' => false,
            'status' => 'rejected',
        ]);

        return $decision;
    }

    public function recallDecision(int $decisionId): ?AIDecision
    {
        return AIDecision::find($decisionId);
    }

    public function getPendingDecisions(?int $tenantId = null): array
    {
        return AIDecision::where('status', 'pending')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->get()
            ->toArray();
    }
}
