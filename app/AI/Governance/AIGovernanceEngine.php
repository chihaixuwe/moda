<?php

namespace App\AI\Governance;

use Illuminate\Support\Facades\Log;

class AIGovernanceEngine
{
    protected GovernanceEngine $governanceEngine;
    protected EthicsRuntime $ethicsRuntime;
    protected DecisionAuditTrail $auditTrail;

    public function __construct(
        GovernanceEngine $governanceEngine,
        EthicsRuntime $ethicsRuntime,
        DecisionAuditTrail $auditTrail
    ) {
        $this->governanceEngine = $governanceEngine;
        $this->ethicsRuntime = $ethicsRuntime;
        $this->auditTrail = $auditTrail;
    }

    public static function make(
        GovernanceEngine $governanceEngine,
        EthicsRuntime $ethicsRuntime,
        DecisionAuditTrail $auditTrail
    ): self {
        return new self($governanceEngine, $ethicsRuntime, $auditTrail);
    }

    public function evaluateDecision(array $decision): array
    {
        $governanceResult = $this->governanceEngine->governAction($decision);
        $ethicsResult = $this->ethicsRuntime->evaluateDecision($decision);

        $result = [
            'governance' => $governanceResult,
            'ethics' => $ethicsResult,
            'approved' => $governanceResult['approved'] && $ethicsResult['compliant'],
            'timestamp' => now()->toDateTimeString(),
        ];

        $this->auditTrail->recordDecision($decision, $result);

        Log::info('[AIGovernanceEngine] Decision evaluated', [
            'decision' => $decision['type'] ?? 'unknown',
            'approved' => $result['approved'],
        ]);

        return $result;
    }
}
