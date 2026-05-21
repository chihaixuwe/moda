<?php

namespace App\AI\Governance;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class AIHumanOverride
{
    public const OVERRIDE_PAUSE = 'pause';
    public const OVERRIDE_RESUME = 'resume';
    public const OVERRIDE_DISABLE = 'disable';
    public const OVERRIDE_ENABLE = 'enable';

    protected ?int $tenantId;
    protected array $overrideState;

    public function __construct(?int $tenantId = null)
    {
        $this->tenantId = $tenantId;
        $this->overrideState = $this->loadOverrideState();
    }

    public static function make(?int $tenantId = null): self
    {
        return new self($tenantId);
    }

    protected function loadOverrideState(): array
    {
        $cacheKey = "ai_override_state_{$this->tenantId}";
        return Cache::get($cacheKey, [
            'global_paused' => false,
            'paused_systems' => [],
            'paused_at' => null,
            'paused_by' => null,
            'pause_reason' => null,
            'disabled_features' => [],
            'override_history' => [],
        ]);
    }

    protected function saveOverrideState(): void
    {
        $cacheKey = "ai_override_state_{$this->tenantId}";
        Cache::put($cacheKey, $this->overrideState, 86400 * 30);
    }

    public function pauseAll(int $userId, string $reason): array
    {
        $this->overrideState['global_paused'] = true;
        $this->overrideState['paused_at'] = Carbon::now()->toDateTimeString();
        $this->overrideState['paused_by'] = $userId;
        $this->overrideState['pause_reason'] = $reason;

        $this->logOverride(self::OVERRIDE_PAUSE, $userId, $reason, ['global' => true]);

        $this->saveOverrideState();

        return [
            'success' => true,
            'message' => '所有 AI 系统已暂停',
            'paused_at' => $this->overrideState['paused_at'],
        ];
    }

    public function resumeAll(int $userId, string $reason): array
    {
        $previousState = $this->overrideState['global_paused'];
        $this->overrideState['global_paused'] = false;

        $this->logOverride(self::OVERRIDE_RESUME, $userId, $reason, ['global' => true, 'previous_state' => $previousState]);

        $this->saveOverrideState();

        return [
            'success' => true,
            'message' => '所有 AI 系统已恢复',
            'resumed_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function pauseSystem(string $system, int $userId, string $reason): array
    {
        if (!in_array($system, $this->overrideState['paused_systems'], true)) {
            $this->overrideState['paused_systems'][] = $system;
        }

        $this->logOverride(self::OVERRIDE_PAUSE, $userId, $reason, ['system' => $system]);

        $this->saveOverrideState();

        return [
            'success' => true,
            'message' => "系统 '{$system}' 已暂停",
            'paused_systems' => $this->overrideState['paused_systems'],
        ];
    }

    public function resumeSystem(string $system, int $userId, string $reason): array
    {
        $this->overrideState['paused_systems'] = array_filter(
            $this->overrideState['paused_systems'],
            fn($s) => $s !== $system
        );

        $this->logOverride(self::OVERRIDE_RESUME, $userId, $reason, ['system' => $system]);

        $this->saveOverrideState();

        return [
            'success' => true,
            'message' => "系统 '{$system}' 已恢复",
            'paused_systems' => $this->overrideState['paused_systems'],
        ];
    }

    public function disableFeature(string $feature, int $userId, string $reason): array
    {
        if (!in_array($feature, $this->overrideState['disabled_features'], true)) {
            $this->overrideState['disabled_features'][] = $feature;
        }

        $this->logOverride(self::OVERRIDE_DISABLE, $userId, $reason, ['feature' => $feature]);

        $this->saveOverrideState();

        return [
            'success' => true,
            'message' => "功能 '{$feature}' 已禁用",
            'disabled_features' => $this->overrideState['disabled_features'],
        ];
    }

    public function enableFeature(string $feature, int $userId, string $reason): array
    {
        $this->overrideState['disabled_features'] = array_filter(
            $this->overrideState['disabled_features'],
            fn($f) => $f !== $feature
        );

        $this->logOverride(self::OVERRIDE_ENABLE, $userId, $reason, ['feature' => $feature]);

        $this->saveOverrideState();

        return [
            'success' => true,
            'message' => "功能 '{$feature}' 已启用",
            'disabled_features' => $this->overrideState['disabled_features'],
        ];
    }

    public function isGloballyPaused(): bool
    {
        return $this->overrideState['global_paused'] === true;
    }

    public function isSystemPaused(string $system): bool
    {
        return in_array($system, $this->overrideState['paused_systems'], true)
            || $this->isGloballyPaused();
    }

    public function isFeatureDisabled(string $feature): bool
    {
        return in_array($feature, $this->overrideState['disabled_features'], true);
    }

    public function canExecute(string $system, ?string $feature = null): bool
    {
        if ($this->isGloballyPaused()) {
            return false;
        }

        if ($this->isSystemPaused($system)) {
            return false;
        }

        if ($feature && $this->isFeatureDisabled($feature)) {
            return false;
        }

        return true;
    }

    public function getState(): array
    {
        return [
            'global_paused' => $this->overrideState['global_paused'],
            'paused_systems' => $this->overrideState['paused_systems'],
            'paused_at' => $this->overrideState['paused_at'],
            'paused_by' => $this->overrideState['paused_by'],
            'pause_reason' => $this->overrideState['pause_reason'],
            'disabled_features' => $this->overrideState['disabled_features'],
            'last_updated' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function logOverride(string $type, int $userId, string $reason, array $details): void
    {
        $this->overrideState['override_history'][] = [
            'type' => $type,
            'user_id' => $userId,
            'reason' => $reason,
            'details' => $details,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        if (count($this->overrideState['override_history']) > 100) {
            $this->overrideState['override_history'] = array_slice(
                $this->overrideState['override_history'],
                -100
            );
        }
    }

    public function getOverrideHistory(int $limit = 50): array
    {
        return array_slice($this->overrideState['override_history'], -$limit);
    }

    public function reset(): void
    {
        $this->overrideState = [
            'global_paused' => false,
            'paused_systems' => [],
            'paused_at' => null,
            'paused_by' => null,
            'pause_reason' => null,
            'disabled_features' => [],
            'override_history' => $this->overrideState['override_history'],
        ];
        $this->saveOverrideState();
    }

    public function toText(): string
    {
        $state = $this->getState();

        $text = "【AI 人工接管】\n\n";

        $globalStatus = $state['global_paused'] ? '🔴 全局暂停' : '🟢 全局正常';
        $text .= "全局状态：{$globalStatus}\n\n";

        if (!empty($state['paused_systems'])) {
            $text .= "⏸️  暂停系统：\n";
            foreach ($state['paused_systems'] as $system) {
                $text .= "  • {$system}\n";
            }
            $text .= "\n";
        }

        if (!empty($state['disabled_features'])) {
            $text .= "🚫 禁用功能：\n";
            foreach ($state['disabled_features'] as $feature) {
                $text .= "  • {$feature}\n";
            }
            $text .= "\n";
        }

        $text .= "功能：\n";
        $text .= "  • pauseAll() - 暂停所有 AI\n";
        $text .= "  • resumeAll() - 恢复所有 AI\n";
        $text .= "  • pauseSystem() - 暂停指定系统\n";
        $text .= "  • resumeSystem() - 恢复指定系统\n";
        $text .= "  • disableFeature() - 禁用功能\n";
        $text .= "  • enableFeature() - 启用功能\n";

        return $text;
    }
}
