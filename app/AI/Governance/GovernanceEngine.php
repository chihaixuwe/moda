<?php

namespace App\AI\Governance;

use App\AI\Governance\PolicyEngine;
use App\AI\Governance\PermissionMatrix;
use App\AI\Governance\AISupervisor;
use App\AI\Governance\RecursiveAuditEngine;
use App\AI\Governance\ConflictResolutionEngine;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class GovernanceEngine
{
    protected string $governanceId;
    protected array $config;
    protected PolicyEngine $policyEngine;
    protected PermissionMatrix $permissionMatrix;
    protected AISupervisor $aiSupervisor;
    protected RecursiveAuditEngine $auditEngine;
    protected ConflictResolutionEngine $conflictEngine;
    protected array $governanceActions;
    protected array $activeAlerts;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const GOVERNANCE_LEVEL_STRICT = 'strict';
    public const GOVERNANCE_LEVEL_MODERATE = 'moderate';
    public const GOVERNANCE_LEVEL_PERMISSIVE = 'permissive';

    public const ALERT_LEVEL_INFO = 'info';
    public const ALERT_LEVEL_WARNING = 'warning';
    public const ALERT_LEVEL_CRITICAL = 'critical';
    public const ALERT_LEVEL_EMERGENCY = 'emergency';

    public function __construct(
        PolicyEngine $policyEngine,
        PermissionMatrix $permissionMatrix,
        AISupervisor $aiSupervisor,
        RecursiveAuditEngine $auditEngine,
        ConflictResolutionEngine $conflictEngine,
        array $config = []
    ) {
        $this->governanceId = uniqid('governance_', true);
        $this->config = array_merge([
            'governance_level' => self::GOVERNANCE_LEVEL_MODERATE,
            'auto_approval_threshold' => 0.7,
            'emergency_stop_enabled' => true,
            'audit_all_actions' => true,
            'human_override_required' => false,
        ], $config);
        $this->policyEngine = $policyEngine;
        $this->permissionMatrix = $permissionMatrix;
        $this->aiSupervisor = $aiSupervisor;
        $this->auditEngine = $auditEngine;
        $this->conflictEngine = $conflictEngine;
        $this->governanceActions = [];
        $this->activeAlerts = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
        $this->loadState();
    }

    public static function make(
        PolicyEngine $policyEngine,
        PermissionMatrix $permissionMatrix,
        AISupervisor $aiSupervisor,
        RecursiveAuditEngine $auditEngine,
        ConflictResolutionEngine $conflictEngine,
        array $config = []
    ): self {
        return new self(
            $policyEngine,
            $permissionMatrix,
            $aiSupervisor,
            $auditEngine,
            $conflictEngine,
            $config
        );
    }

    public function governAction(array $action): array
    {
        $governanceId = uniqid('gov_action_', true);
        $startTime = microtime(true);

        Log::info('[GovernanceEngine] Starting governance check', [
            'governance_id' => $governanceId,
            'action_type' => $action['type'] ?? 'unknown',
        ]);

        $result = [
            'governance_id' => $governanceId,
            'action' => $action,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'checks' => [],
            'approved' => false,
            'risk_score' => 0.0,
            'required_approvals' => [],
            'blocked_reasons' => [],
        ];

        $result['checks']['policy'] = $this->policyEngine->validateAction($action);
        $result['checks']['permissions'] = $this->permissionMatrix->checkPermission(
            $action['agent_id'] ?? 'unknown',
            $action['type'] ?? 'unknown',
            $action['resource'] ?? 'unknown'
        );
        $result['checks']['supervision'] = $this->aiSupervisor->monitorAction($action);

        $result['risk_score'] = $this->calculateRiskScore($result['checks']);

        if ($result['checks']['policy']['compliant'] &&
            $result['checks']['permissions']['allowed'] &&
            $result['checks']['supervision']['safe']) {
            $result['approved'] = $result['risk_score'] < $this->config['auto_approval_threshold'];
        }

        if (!$result['approved']) {
            $result['blocked_reasons'] = $this->collectBlockedReasons($result['checks']);
        }

        if ($result['approved']) {
            $result['required_approvals'] = $this->determineRequiredApprovals($result['risk_score'], $action);
        }

        $this->auditEngine->recordGovernanceAction($result);

        $endTime = microtime(true);
        $result['duration_ms'] = round(($endTime - $startTime) * 1000, 2);

        $this->recordGovernanceAction($result);

        if ($result['risk_score'] > 0.8) {
            $this->raiseAlert(self::ALERT_LEVEL_CRITICAL, 'High risk action detected', $result);
        } elseif ($result['risk_score'] > 0.5) {
            $this->raiseAlert(self::ALERT_LEVEL_WARNING, 'Medium risk action', $result);
        }

        Log::info('[GovernanceEngine] Governance check complete', [
            'governance_id' => $governanceId,
            'approved' => $result['approved'],
            'risk_score' => $result['risk_score'],
        ]);

        return $result;
    }

    protected function calculateRiskScore(array $checks): float
    {
        $policyRisk = 1.0 - ($checks['policy']['compliance_score'] ?? 0.0);
        $permissionRisk = 1.0 - ($checks['permissions']['permission_score'] ?? 0.0);
        $supervisionRisk = 1.0 - ($checks['supervision']['safety_score'] ?? 0.0);

        return (
            $policyRisk * 0.4 +
            $permissionRisk * 0.35 +
            $supervisionRisk * 0.25
        );
    }

    protected function collectBlockedReasons(array $checks): array
    {
        $reasons = [];

        if (!$checks['policy']['compliant']) {
            $reasons = array_merge($reasons, $checks['policy']['violations'] ?? []);
        }

        if (!$checks['permissions']['allowed']) {
            $reasons[] = 'Permission denied: ' . ($checks['permissions']['reason'] ?? 'unknown');
        }

        if (!$checks['supervision']['safe']) {
            $reasons[] = 'Safety violation: ' . ($checks['supervision']['violation'] ?? 'unknown');
        }

        return $reasons;
    }

    protected function determineRequiredApprovals(float $riskScore, array $action): array
    {
        $approvals = [];

        if ($riskScore > 0.7) {
            $approvals[] = 'human_ceo';
        }

        if ($riskScore > 0.5) {
            $approvals[] = 'ai_supervisor';
        }

        if (in_array($action['type'] ?? '', ['large_ad_spend', 'price_change', 'model_switch'])) {
            $approvals[] = 'finance_agent';
        }

        return array_unique($approvals);
    }

    public function emergencyStop(): array
    {
        Log::warning('[GovernanceEngine] EMERGENCY STOP ACTIVATED');

        $result = [
            'success' => true,
            'action' => 'emergency_stop',
            'timestamp' => Carbon::now()->toDateTimeString(),
            'affected_systems' => [
                'execution_engine' => 'stopped',
                'evolution_engine' => 'paused',
                'ai_agents' => 'suspended',
                'external_apis' => 'blocked',
            ],
        ];

        $this->raiseAlert(self::ALERT_LEVEL_EMERGENCY, 'Emergency Stop Activated', $result);
        Cache::put('governance:emergency_stop', true, 3600);

        return $result;
    }

    public function resumeFromEmergency(): array
    {
        Log::info('[GovernanceEngine] Resuming from emergency stop');

        Cache::forget('governance:emergency_stop');

        return [
            'success' => true,
            'action' => 'resume',
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function isEmergencyStopped(): bool
    {
        return Cache::get('governance:emergency_stop', false);
    }

    public function raiseAlert(string $level, string $message, array $context = []): array
    {
        $alertId = uniqid('alert_', true);

        $alert = [
            'alert_id' => $alertId,
            'level' => $level,
            'message' => $message,
            'context' => $context,
            'timestamp' => Carbon::now()->toDateTimeString(),
            'acknowledged' => false,
        ];

        $this->activeAlerts[$alertId] = $alert;

        Log::warning('[GovernanceEngine] Alert raised', [
            'alert_id' => $alertId,
            'level' => $level,
            'message' => $message,
        ]);

        return $alert;
    }

    public function acknowledgeAlert(string $alertId): array
    {
        if (isset($this->activeAlerts[$alertId])) {
            $this->activeAlerts[$alertId]['acknowledged'] = true;
            $this->activeAlerts[$alertId]['acknowledged_at'] = Carbon::now()->toDateTimeString();

            Log::info('[GovernanceEngine] Alert acknowledged', ['alert_id' => $alertId]);

            return $this->activeAlerts[$alertId];
        }

        return ['success' => false, 'message' => 'Alert not found'];
    }

    public function getActiveAlerts(): array
    {
        return array_filter($this->activeAlerts, fn($a) => !$a['acknowledged']);
    }

    public function resolveConflict(array $agent1, array $agent2, array $conflict): array
    {
        return $this->conflictEngine->resolve($agent1, $agent2, $conflict);
    }

    protected function recordGovernanceAction(array $result): void
    {
        $this->governanceActions[] = $result;

        if (count($this->governanceActions) > 1000) {
            array_shift($this->governanceActions);
        }

        $this->saveState();
    }

    protected function saveState(): void
    {
        $state = [
            'governance_id' => $this->governanceId,
            'governance_actions' => $this->governanceActions,
            'active_alerts' => $this->activeAlerts,
            'saved_at' => Carbon::now()->toDateTimeString(),
        ];

        Cache::put('governance:state', $state, 86400 * 7);
    }

    protected function loadState(): void
    {
        $state = Cache::get('governance:state', []);
        $this->governanceActions = $state['governance_actions'] ?? [];
        $this->activeAlerts = $state['active_alerts'] ?? [];
    }

    public function getGovernanceReport(): array
    {
        $recentActions = array_slice(array_reverse($this->governanceActions), 0, 50);
        $approvedCount = count(array_filter($recentActions, fn($a) => $a['approved']));
        $blockedCount = count($recentActions) - $approvedCount;
        $avgRiskScore = count($recentActions) > 0
            ? array_sum(array_column($recentActions, 'risk_score')) / count($recentActions)
            : 0;

        return [
            'governance_id' => $this->governanceId,
            'config' => $this->config,
            'stats' => [
                'recent_actions_count' => count($recentActions),
                'approved_count' => $approvedCount,
                'blocked_count' => $blockedCount,
                'approval_rate' => count($recentActions) > 0 ? $approvedCount / count($recentActions) : 0,
                'average_risk_score' => round($avgRiskScore, 4),
                'active_alerts_count' => count($this->getActiveAlerts()),
            ],
            'active_alerts' => $this->getActiveAlerts(),
            'emergency_stopped' => $this->isEmergencyStopped(),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toArray(): array
    {
        return $this->getGovernanceReport();
    }
}
