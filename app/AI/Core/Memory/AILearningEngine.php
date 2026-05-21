<?php

namespace App\AI\Core\Memory;

use App\Models\AILearningLog;

class AILearningEngine
{
    protected array $learningLogs = [];

    public function recordLearning(string $aiRole, string $eventType, array $context, array $result, bool $approved = false, bool $success = true, ?int $tenantId = null): AILearningLog
    {
        $log = AILearningLog::create([
            'tenant_id' => $tenantId,
            'ai_role' => $aiRole,
            'event_type' => $eventType,
            'context' => $context,
            'result' => $result,
            'approved' => $approved,
            'success' => $success,
        ]);

        $this->learningLogs[$log->id] = $log->toArray();

        return $log;
    }

    public function optimizeRule(string $aiRole, string $ruleKey, array $oldRule, array $newRule, ?string $reason = null, ?int $tenantId = null): array
    {
        $learningLog = AILearningLog::create([
            'tenant_id' => $tenantId,
            'ai_role' => $aiRole,
            'event_type' => 'rule_optimization',
            'context' => [
                'rule_key' => $ruleKey,
                'old_rule' => $oldRule,
                'reason' => $reason,
            ],
            'result' => [
                'new_rule' => $newRule,
                'optimized_at' => now()->toDateTimeString(),
            ],
            'success' => true,
        ]);

        return [
            'log_id' => $learningLog->id,
            'rule_key' => $ruleKey,
            'new_rule' => $newRule,
        ];
    }

    public function getLearningHistory(string $aiRole, string $eventType = null, ?int $tenantId = null, int $limit = 100): array
    {
        $query = AILearningLog::where('ai_role', $aiRole);

        if ($eventType) {
            $query->where('event_type', $eventType);
        }

        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        return $query->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    public function getSuccessRateForAI(string $aiRole, ?int $tenantId = null): float
    {
        $query = AILearningLog::where('ai_role', $aiRole);

        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        $total = $query->count();
        $successful = $query->where('success', true)->count();

        return $total > 0 ? ($successful / $total) : 0;
    }

    public function adaptThreshold(string $aiRole, string $metricKey, float $oldThreshold, float $newThreshold, ?int $tenantId = null): array
    {
        return $this->optimizeRule($aiRole, "threshold_{$metricKey}", ['threshold' => $oldThreshold], ['threshold' => $newThreshold], "Adaptation: {$oldThreshold} -> {$newThreshold}", $tenantId);
    }
}
