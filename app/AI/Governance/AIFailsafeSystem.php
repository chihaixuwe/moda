<?php

namespace App\AI\Governance;

use App\AI\Core\DecisionEngine\DecisionContext;
use App\AI\Governance\EntropyShield;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AIFailsafeSystem
{
    public const MODE_NORMAL = 'normal';
    public const MODE_ADVISORY = 'advisory';
    public const MODE_SAFE = 'safe';
    public const MODE_DISABLED = 'disabled';

    protected ?int $tenantId;
    protected AIPolicyEngine $policyEngine;
    protected AIRiskControl $riskControl;
    protected AIHumanOverride $humanOverride;
    protected EntropyShield $entropyShield;
    protected array $failsafeState;

    public function __construct(
        ?int $tenantId = null,
        ?AIPolicyEngine $policyEngine = null,
        ?AIRiskControl $riskControl = null,
        ?AIHumanOverride $humanOverride = null
    ) {
        $this->tenantId = $tenantId;
        $this->policyEngine = $policyEngine ?? AIPolicyEngine::make($tenantId);
        $this->riskControl = $riskControl ?? AIRiskControl::make($tenantId);
        $this->humanOverride = $humanOverride ?? AIHumanOverride::make($tenantId);
        $this->entropyShield = EntropyShield::make();
        $this->failsafeState = $this->loadFailsafeState();
    }

    public static function make(
        ?int $tenantId = null,
        ?AIPolicyEngine $policyEngine = null,
        ?AIRiskControl $riskControl = null,
        ?AIHumanOverride $humanOverride = null
    ): self {
        return new self($tenantId, $policyEngine, $riskControl, $humanOverride);
    }

    protected function loadFailsafeState(): array
    {
        $cacheKey = "ai_failsafe_state_{$this->tenantId}";
        return Cache::get($cacheKey, [
            'current_mode' => self::MODE_NORMAL,
            'last_mode_change' => null,
            'mode_change_reason' => null,
            'consecutive_failures' => 0,
            'data_anomalies' => 0,
            'last_failure_at' => null,
            'trigger_history' => [],
        ]);
    }

    protected function saveFailsafeState(): void
    {
        $cacheKey = "ai_failsafe_state_{$this->tenantId}";
        Cache::put($cacheKey, $this->failsafeState, 86400);
    }

    public function evaluateAndExecute(DecisionContext $decision, callable $executeCallback): array
    {
        $status = $this->checkStatus();

        if (!$status['can_execute']) {
            return [
                'success' => false,
                'mode' => $status['mode'],
                'reason' => $status['reason'],
                'decision' => $decision->toArray(),
            ];
        }

        $policyCheck = $this->policyEngine->canExecute($decision);

        if ($policyCheck['denied']) {
            $this->triggerModeChange(self::MODE_ADVISORY, 'Policy denied');
            return [
                'success' => false,
                'mode' => $this->failsafeState['current_mode'],
                'reason' => 'Policy denied execution',
                'policy_check' => $policyCheck,
            ];
        }

        if ($policyCheck['requires_approval']) {
            return [
                'success' => false,
                'mode' => $this->failsafeState['current_mode'],
                'reason' => 'Approval required',
                'policy_check' => $policyCheck,
            ];
        }

        $monitorResult = $this->entropyShield->monitor($executeCallback, 'decision_execution');

        if ($monitorResult['exception'] instanceof \Throwable) {
            $this->recordFailure($monitorResult['exception']->getMessage());
            return [
                'success' => false,
                'mode' => $this->failsafeState['current_mode'],
                'error' => $monitorResult['exception']->getMessage(),
                'entropy_shield' => $monitorResult['record'],
            ];
        }

        if ($monitorResult['record']['vetoed']) {
            $this->recordFailure('EntropyShield vetoed execution');
            return [
                'success' => false,
                'mode' => $this->failsafeState['current_mode'],
                'error' => 'Execution vetoed by EntropyShield',
                'entropy_shield' => $monitorResult['record'],
            ];
        }

        $this->recordSuccess();
        return [
            'success' => true,
            'mode' => $this->failsafeState['current_mode'],
            'result' => $monitorResult['result'],
            'entropy_shield' => $monitorResult['record'],
        ];
    }

    public function checkStatus(): array
    {
        if ($this->humanOverride->isGloballyPaused()) {
            return [
                'can_execute' => false,
                'mode' => self::MODE_DISABLED,
                'reason' => 'AI globally paused by human override',
            ];
        }

        $riskStatus = $this->riskControl->checkSystemStatus();

        if ($riskStatus['is_critical']) {
            $this->triggerModeChange(self::MODE_SAFE, 'Critical risk detected');
            return [
                'can_execute' => false,
                'mode' => $this->failsafeState['current_mode'],
                'reason' => 'Critical risk, system in safe mode',
            ];
        }

        if ($riskStatus['is_warning']) {
            $this->triggerModeChange(self::MODE_ADVISORY, 'Warning detected');
            return [
                'can_execute' => false,
                'mode' => $this->failsafeState['current_mode'],
                'reason' => 'Warning detected, system in advisory mode',
            ];
        }

        if ($this->failsafeState['consecutive_failures'] >= 3) {
            $this->triggerModeChange(self::MODE_SAFE, 'Too many failures');
            return [
                'can_execute' => false,
                'mode' => $this->failsafeState['current_mode'],
                'reason' => 'Too many consecutive failures',
            ];
        }

        if ($this->failsafeState['current_mode'] !== self::MODE_NORMAL) {
            $this->tryRecover();
        }

        return [
            'can_execute' => true,
            'mode' => $this->failsafeState['current_mode'],
            'reason' => 'System normal',
        ];
    }

    public function triggerModeChange(string $newMode, string $reason): void
    {
        $oldMode = $this->failsafeState['current_mode'];

        if ($oldMode === $newMode) {
            return;
        }

        $this->failsafeState['current_mode'] = $newMode;
        $this->failsafeState['last_mode_change'] = Carbon::now()->toDateTimeString();
        $this->failsafeState['mode_change_reason'] = $reason;

        $this->failsafeState['trigger_history'][] = [
            'old_mode' => $oldMode,
            'new_mode' => $newMode,
            'reason' => $reason,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->failsafeState['trigger_history']) > 50) {
            $this->failsafeState['trigger_history'] = array_slice(
                $this->failsafeState['trigger_history'],
                -50
            );
        }

        Log::channel('ai_audit')->warning("AI Failsafe Mode Change", [
            'tenant_id' => $this->tenantId,
            'old_mode' => $oldMode,
            'new_mode' => $newMode,
            'reason' => $reason,
        ]);

        $this->saveFailsafeState();
    }

    protected function recordSuccess(): void
    {
        $this->failsafeState['consecutive_failures'] = 0;
        $this->riskControl->recordSuccess();
        $this->saveFailsafeState();
    }

    protected function recordFailure(string $reason): void
    {
        $this->failsafeState['consecutive_failures']++;
        $this->failsafeState['last_failure_at'] = Carbon::now()->toDateTimeString();
        $this->riskControl->recordError('execution_failure', $reason);
        $this->saveFailsafeState();
    }

    public function recordDataAnomaly(string $reason): void
    {
        $this->failsafeState['data_anomalies']++;
        $this->triggerModeChange(self::MODE_ADVISORY, "Data anomaly: {$reason}");
        $this->saveFailsafeState();
    }

    protected function tryRecover(): void
    {
        if ($this->failsafeState['consecutive_failures'] === 0
            && $this->failsafeState['data_anomalies'] < 5) {
            $this->triggerModeChange(self::MODE_NORMAL, 'System recovered');
        }
    }

    public function reset(): void
    {
        $this->failsafeState = [
            'current_mode' => self::MODE_NORMAL,
            'last_mode_change' => null,
            'mode_change_reason' => null,
            'consecutive_failures' => 0,
            'data_anomalies' => 0,
            'last_failure_at' => null,
            'trigger_history' => $this->failsafeState['trigger_history'],
        ];
        $this->riskControl->reset();
        $this->saveFailsafeState();
    }

    public function getState(): array
    {
        return [
            'mode' => $this->failsafeState['current_mode'],
            'mode_label' => $this->getModeLabel($this->failsafeState['current_mode']),
            'last_mode_change' => $this->failsafeState['last_mode_change'],
            'mode_change_reason' => $this->failsafeState['mode_change_reason'],
            'consecutive_failures' => $this->failsafeState['consecutive_failures'],
            'data_anomalies' => $this->failsafeState['data_anomalies'],
            'last_failure_at' => $this->failsafeState['last_failure_at'],
            'human_override' => $this->humanOverride->getState(),
            'risk_control' => $this->riskControl->checkSystemStatus(),
        ];
    }

    protected function getModeLabel(string $mode): string
    {
        return match ($mode) {
            self::MODE_NORMAL => '🟢 正常模式',
            self::MODE_ADVISORY => '🟡 建议模式',
            self::MODE_SAFE => '🟠 安全模式',
            self::MODE_DISABLED => '🔴 已禁用',
            default => $mode,
        };
    }

    public function toText(): string
    {
        $state = $this->getState();

        $text = "【AI 熔断系统】\n\n";
        $text .= "当前模式：{$state['mode_label']}\n\n";

        if ($state['last_mode_change']) {
            $text .= "上次模式变更：{$state['last_mode_change']}\n";
            $text .= "变更原因：{$state['mode_change_reason']}\n\n";
        }

        $text .= "📊 熔断指标：\n";
        $text .= "  • 连续失败次数：{$state['consecutive_failures']}\n";
        $text .= "  • 数据异常次数：{$state['data_anomalies']}\n";

        if ($state['last_failure_at']) {
            $text .= "  • 上次失败：{$state['last_failure_at']}\n";
        }

        $text .= "\n🔄 模式说明：\n";
        $text .= "  • 🟢 正常模式：AI 自动执行\n";
        $text .= "  • 🟡 建议模式：只建议不执行\n";
        $text .= "  • 🟠 安全模式：暂停自动化\n";
        $text .= "  • 🔴 已禁用：AI 完全停止\n";

        return $text;
    }
}
