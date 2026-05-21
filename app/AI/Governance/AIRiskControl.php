<?php

namespace App\AI\Governance;

use App\Models\AIAction;
use App\Models\AIDecision;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class AIRiskControl
{
    public const STATUS_NORMAL = 'normal';
    public const STATUS_WARNING = 'warning';
    public const STATUS_CRITICAL = 'critical';
    public const STATUS_BLOCKED = 'blocked';

    protected ?int $tenantId;
    protected array $riskMetrics;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
        $this->riskMetrics = $this->loadRiskMetrics();
    }

    public static function make(?int $tenantId = null): self
    {
        return new self($tenantId);
    }

    protected function loadRiskMetrics(): array
    {
        $cacheKey = "ai_risk_metrics_{$this->tenantId}";
        return Cache::get($cacheKey, [
            'consecutive_errors' => 0,
            'last_error_at' => null,
            'blocked_systems' => [],
            'supplier_blacklist' => [],
            'prediction_error_rate' => 0,
            'prediction_samples' => 0,
        ]);
    }

    protected function saveRiskMetrics(): void
    {
        $cacheKey = "ai_risk_metrics_{$this->tenantId}";
        Cache::put($cacheKey, $this->riskMetrics, 86400);
    }

    public function checkSystemStatus(): array
    {
        $status = self::STATUS_NORMAL;
        $warnings = [];

        if ($this->riskMetrics['consecutive_errors'] >= 3) {
            $status = self::STATUS_CRITICAL;
            $warnings[] = "连续 {$this->riskMetrics['consecutive_errors']} 次错误";
        } elseif ($this->riskMetrics['consecutive_errors'] >= 1) {
            $status = self::STATUS_WARNING;
            $warnings[] = "最近有错误发生";
        }

        if ($this->riskMetrics['prediction_error_rate'] > 0.4) {
            $status = self::STATUS_WARNING;
            $warnings[] = "预测误差率 " . round($this->riskMetrics['prediction_error_rate'] * 100, 1) . "% > 40%";
        }

        if (!empty($this->riskMetrics['blocked_systems'])) {
            $status = $status === self::STATUS_NORMAL ? self::STATUS_WARNING : $status;
            $warnings[] = "部分系统被封锁: " . implode(', ', $this->riskMetrics['blocked_systems']);
        }

        return [
            'status' => $status,
            'is_normal' => $status === self::STATUS_NORMAL,
            'is_warning' => $status === self::STATUS_WARNING,
            'is_critical' => $status === self::STATUS_CRITICAL,
            'is_blocked' => $status === self::STATUS_BLOCKED,
            'warnings' => $warnings,
            'metrics' => $this->riskMetrics,
            'checked_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function recordSuccess(): void
    {
        $this->riskMetrics['consecutive_errors'] = 0;
        $this->saveRiskMetrics();
    }

    public function recordError(string $errorType, ?string $message = null): void
    {
        $this->riskMetrics['consecutive_errors']++;
        $this->riskMetrics['last_error_at'] = Carbon::now()->toDateTimeString();
        $this->riskMetrics['last_error_type'] = $errorType;
        $this->riskMetrics['last_error_message'] = $message;

        if ($this->riskMetrics['consecutive_errors'] >= 3) {
            $this->triggerBlock('auto_purchase');
            $this->triggerBlock('auto_transfer');
        }

        $this->saveRiskMetrics();
    }

    public function recordPredictionError(float $errorRate): void
    {
        $this->riskMetrics['prediction_samples']++;
        $totalSamples = $this->riskMetrics['prediction_samples'];
        $currentRate = $this->riskMetrics['prediction_error_rate'];

        $this->riskMetrics['prediction_error_rate'] = (
            ($currentRate * ($totalSamples - 1)) + $errorRate
        ) / $totalSamples;

        if ($this->riskMetrics['prediction_error_rate'] > 0.4) {
            $this->triggerBlock('forecast_based_decisions');
        }

        $this->saveRiskMetrics();
    }

    public function triggerBlock(string $system): void
    {
        if (!in_array($system, $this->riskMetrics['blocked_systems'], true)) {
            $this->riskMetrics['blocked_systems'][] = $system;
            $this->saveRiskMetrics();
        }
    }

    public function releaseBlock(string $system): void
    {
        $this->riskMetrics['blocked_systems'] = array_filter(
            $this->riskMetrics['blocked_systems'],
            fn($s) => $s !== $system
        );
        $this->saveRiskMetrics();
    }

    public function isSystemBlocked(string $system): bool
    {
        return in_array($system, $this->riskMetrics['blocked_systems'], true);
    }

    public function blacklistSupplier(int $supplierId, ?string $reason = null): void
    {
        $this->riskMetrics['supplier_blacklist'][$supplierId] = [
            'supplier_id' => $supplierId,
            'reason' => $reason,
            'blacklisted_at' => Carbon::now()->toDateTimeString(),
        ];
        $this->saveRiskMetrics();
    }

    public function whitelistSupplier(int $supplierId): void
    {
        unset($this->riskMetrics['supplier_blacklist'][$supplierId]);
        $this->saveRiskMetrics();
    }

    public function isSupplierBlacklisted(int $supplierId): bool
    {
        return isset($this->riskMetrics['supplier_blacklist'][$supplierId]);
    }

    public function canExecuteAction(string $actionType): bool
    {
        $status = $this->checkSystemStatus();

        if ($status['is_critical']) {
            return false;
        }

        if ($this->isSystemBlocked($actionType)) {
            return false;
        }

        return true;
    }

    public function reset(): void
    {
        $this->riskMetrics = [
            'consecutive_errors' => 0,
            'last_error_at' => null,
            'blocked_systems' => [],
            'supplier_blacklist' => [],
            'prediction_error_rate' => 0,
            'prediction_samples' => 0,
        ];
        $this->saveRiskMetrics();
    }

    public function toText(): string
    {
        $status = $this->checkSystemStatus();

        $statusLabel = match ($status['status']) {
            self::STATUS_NORMAL => '✅ 正常',
            self::STATUS_WARNING => '⚠ 警告',
            self::STATUS_CRITICAL => '🔴 严重',
            self::STATUS_BLOCKED => '🚫 封锁',
            default => $status['status'],
        };

        $text = "【AI 风险控制】\n\n";
        $text .= "系统状态：{$statusLabel}\n\n";

        if (!empty($status['warnings'])) {
            $text .= "⚠ 警告：\n";
            foreach ($status['warnings'] as $warning) {
                $text .= "  • {$warning}\n";
            }
            $text .= "\n";
        }

        $text .= "📊 风险指标：\n";
        $text .= "  • 连续错误次数：{$this->riskMetrics['consecutive_errors']}\n";
        $text .= "  • 预测误差率：" . round($this->riskMetrics['prediction_error_rate'] * 100, 1) . "%\n";
        $text .= "  • 预测样本数：{$this->riskMetrics['prediction_samples']}\n";

        if (!empty($this->riskMetrics['blocked_systems'])) {
            $text .= "\n🚫 被封锁系统：" . implode(', ', $this->riskMetrics['blocked_systems']);
        }

        if (!empty($this->riskMetrics['supplier_blacklist'])) {
            $text .= "\n🚫 供应商黑名单：" . count($this->riskMetrics['supplier_blacklist']) . " 个";
        }

        return $text;
    }
}
