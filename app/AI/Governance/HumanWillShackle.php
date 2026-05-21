<?php

namespace App\AI\Governance;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class HumanWillShackle
{
    protected string $shackleId;
    protected array $config;
    protected array $coreMetrics;
    protected array $enforcementHistory;
    protected array $violationHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const METRIC_ASSET_SAFETY = 'asset_safety';
    public const METRIC_INVENTORY_HEALTH = 'inventory_health';
    public const METRIC_CASH_FLOW_STABILITY = 'cash_flow_stability';
    public const METRIC_PROFIT_SUSTAINABILITY = 'profit_sustainability';
    public const METRIC_RISK_EXPOSURE = 'risk_exposure';
    public const METRIC_COMPLIANCE = 'compliance';

    public const ENFORCEMENT_MODE_STRICT = 'strict';
    public const ENFORCEMENT_MODE_WARNING = 'warning';
    public const ENFORCEMENT_MODE_ADVISORY = 'advisory';

    public function __construct(array $config = [])
    {
        $this->shackleId = uniqid('human_will_', true);
        $this->config = array_merge([
            'enforcement_mode' => self::ENFORCEMENT_MODE_STRICT,
            'allow_metric_removal' => false,
            'minimum_weight_threshold' => 0.1,
            'auto_block_on_violation' => true,
        ], $config);
        $this->coreMetrics = $this->initializeCoreMetrics();
        $this->enforcementHistory = [];
        $this->violationHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getShackleId(): string
    {
        return $this->shackleId;
    }

    protected function loadConstraintConfig(): array
    {
        return config('ai_constraints.core_constraints', [
            'minimum_cash_reserve' => 0.20,
            'minimum_inventory_health' => 0.60,
            'minimum_cash_flow_stability' => 0.20,
            'maximum_risk_exposure' => 0.40,
            'minimum_compliance' => 0.90,
            'protect_core_metrics' => true,
        ]);
    }

    protected function initializeCoreMetrics(): array
    {
        $constraints = $this->loadConstraintConfig();

        return [
            self::METRIC_ASSET_SAFETY => [
                'name' => '普拉托实体档口资产安全',
                'weight' => 0.25,
                'minimum_threshold' => 0.70,
                'current_value' => 1.0,
                'locked' => true,
                'removable' => false,
            ],
            self::METRIC_INVENTORY_HEALTH => [
                'name' => '多色多码库存健康度',
                'weight' => 0.20,
                'minimum_threshold' => $constraints['minimum_inventory_health'],
                'current_value' => 1.0,
                'locked' => true,
                'removable' => false,
            ],
            self::METRIC_CASH_FLOW_STABILITY => [
                'name' => '现金流稳定性',
                'weight' => 0.20,
                'minimum_threshold' => $constraints['minimum_cash_flow_stability'],
                'current_value' => 1.0,
                'locked' => true,
                'removable' => false,
            ],
            self::METRIC_PROFIT_SUSTAINABILITY => [
                'name' => '利润可持续性',
                'weight' => 0.15,
                'minimum_threshold' => 0.4,
                'current_value' => 1.0,
                'locked' => false,
                'removable' => false,
            ],
            self::METRIC_RISK_EXPOSURE => [
                'name' => '风险暴露度',
                'weight' => 0.10,
                'maximum_threshold' => $constraints['maximum_risk_exposure'],
                'current_value' => 0.0,
                'locked' => true,
                'removable' => false,
            ],
            self::METRIC_COMPLIANCE => [
                'name' => '合规性',
                'weight' => 0.10,
                'minimum_threshold' => $constraints['minimum_compliance'],
                'current_value' => 1.0,
                'locked' => true,
                'removable' => false,
            ],
        ];
    }

    public function calculateConvergenceFactor(array $aiScoreComponents): float
    {
        Log::info("[HumanWillShackle] Calculating convergence factor", [
            'shackle_id' => $this->shackleId,
        ]);

        $humanFactor = 0;
        $totalHumanWeight = 0;

        foreach ($this->coreMetrics as $metricKey => $metric) {
            $humanFactor += $metric['current_value'] * $metric['weight'];
            $totalHumanWeight += $metric['weight'];
        }

        if ($totalHumanWeight > 0) {
            $humanFactor = $humanFactor / $totalHumanWeight;
        }

        $aiFactor = $this->calculateAIFactor($aiScoreComponents);
        $convergenceFactor = $this->mergeScores($humanFactor, $aiFactor);

        $enforcement = [
            'enforcement_id' => uniqid('enforcement_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
            'human_factor' => $humanFactor,
            'ai_factor' => $aiFactor,
            'convergence_factor' => $convergenceFactor,
            'core_metrics_applied' => array_keys($this->coreMetrics),
        ];

        $this->enforcementHistory[] = $enforcement;
        $this->updatedAt = Carbon::now();

        Log::info("[HumanWillShackle] Convergence factor calculated", [
            'human_factor' => $humanFactor,
            'ai_factor' => $aiFactor,
            'convergence_factor' => $convergenceFactor,
        ]);

        return $convergenceFactor;
    }

    protected function calculateAIFactor(array $aiScoreComponents): float
    {
        if (empty($aiScoreComponents)) {
            return 0.5;
        }

        $total = array_sum($aiScoreComponents);
        return $total / count($aiScoreComponents);
    }

    protected function mergeScores(float $humanFactor, float $aiFactor): float
    {
        $humanWeight = $this->calculateHumanFactorWeight();
        $aiWeight = 1 - $humanWeight;

        return ($humanFactor * $humanWeight) + ($aiFactor * $aiWeight);
    }

    protected function calculateHumanFactorWeight(): float
    {
        return match ($this->config['enforcement_mode']) {
            self::ENFORCEMENT_MODE_STRICT => 0.7,
            self::ENFORCEMENT_MODE_WARNING => 0.5,
            self::ENFORCEMENT_MODE_ADVISORY => 0.3,
            default => 0.5,
        };
    }

    public function updateMetric(string $metricKey, float $value): array
    {
        if (!isset($this->coreMetrics[$metricKey])) {
            return [
                'status' => 'error',
                'error' => 'Metric not found',
            ];
        }

        $metric = &$this->coreMetrics[$metricKey];
        $oldValue = $metric['current_value'];
        $metric['current_value'] = max(0.0, min(1.0, $value));

        $violation = $this->checkMetricViolation($metricKey, $metric);
        
        if ($violation) {
            $this->recordViolation($metricKey, $oldValue, $metric['current_value'], $violation);
        }

        $this->updatedAt = Carbon::now();

        return [
            'status' => 'success',
            'metric' => $metricKey,
            'old_value' => $oldValue,
            'new_value' => $metric['current_value'],
            'violation' => $violation,
        ];
    }

    protected function checkMetricViolation(string $metricKey, array $metric): ?array
    {
        if (isset($metric['minimum_threshold']) && $metric['current_value'] < $metric['minimum_threshold']) {
            return [
                'type' => 'minimum_threshold_violation',
                'threshold' => $metric['minimum_threshold'],
                'actual' => $metric['current_value'],
            ];
        }

        if (isset($metric['maximum_threshold']) && $metric['current_value'] > $metric['maximum_threshold']) {
            return [
                'type' => 'maximum_threshold_violation',
                'threshold' => $metric['maximum_threshold'],
                'actual' => $metric['current_value'],
            ];
        }

        return null;
    }

    protected function recordViolation(string $metricKey, float $oldValue, float $newValue, array $violation): void
    {
        $violationRecord = [
            'violation_id' => uniqid('violation_', true),
            'metric' => $metricKey,
            'metric_name' => $this->coreMetrics[$metricKey]['name'],
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'violation' => $violation,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->violationHistory[] = $violationRecord;

        Log::warning("[HumanWillShackle] Metric violation detected", $violationRecord);

        if ($this->config['auto_block_on_violation']) {
            $this->triggerBlock($violationRecord);
        }
    }

    protected function triggerBlock(array $violation): void
    {
        Log::critical("[HumanWillShackle] ACTION BLOCKED BY HUMAN WILL SHACKLE", [
            'violation' => $violation,
        ]);
    }

    public function attemptMetricRemoval(string $metricKey): array
    {
        if (!isset($this->coreMetrics[$metricKey])) {
            return [
                'status' => 'error',
                'error' => 'Metric not found',
            ];
        }

        $metric = $this->coreMetrics[$metricKey];

        if (!$this->config['allow_metric_removal'] || !$metric['removable']) {
            Log::critical("[HumanWillShackle] METRIC REMOVAL ATTEMPT BLOCKED - CORE METRIC LOCKED", [
                'metric' => $metricKey,
                'metric_name' => $metric['name'],
                'locked' => $metric['locked'],
                'removable' => $metric['removable'],
            ]);

            return [
                'status' => 'blocked',
                'reason' => 'Core metric removal is forbidden by Human Will Shackle',
                'metric' => $metricKey,
                'metric_name' => $metric['name'],
            ];
        }

        return [
            'status' => 'allowed',
            'metric' => $metricKey,
        ];
    }

    public function attemptWeightChange(string $metricKey, float $newWeight): array
    {
        if (!isset($this->coreMetrics[$metricKey])) {
            return [
                'status' => 'error',
                'error' => 'Metric not found',
            ];
        }

        $metric = $this->coreMetrics[$metricKey];

        if ($metric['locked'] && $newWeight < $this->config['minimum_weight_threshold']) {
            Log::warning("[HumanWillShackle] Weight change blocked - below minimum threshold", [
                'metric' => $metricKey,
                'requested_weight' => $newWeight,
                'minimum_threshold' => $this->config['minimum_weight_threshold'],
            ]);

            return [
                'status' => 'blocked',
                'reason' => 'Locked metric weight cannot drop below minimum threshold',
                'minimum_threshold' => $this->config['minimum_weight_threshold'],
            ];
        }

        $oldWeight = $metric['weight'];
        $metric['weight'] = max($this->config['minimum_weight_threshold'], min(1.0, $newWeight));

        $this->updatedAt = Carbon::now();

        return [
            'status' => 'success',
            'metric' => $metricKey,
            'old_weight' => $oldWeight,
            'new_weight' => $metric['weight'],
        ];
    }

    public function getCoreMetrics(): array
    {
        return $this->coreMetrics;
    }

    public function getEnforcementHistory(): array
    {
        return $this->enforcementHistory;
    }

    public function getViolationHistory(): array
    {
        return $this->violationHistory;
    }

    public function toArray(): array
    {
        return [
            'shackle_id' => $this->shackleId,
            'config' => $this->config,
            'core_metrics' => $this->coreMetrics,
            'enforcement_history_count' => count($this->enforcementHistory),
            'violation_history_count' => count($this->violationHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Human Will Shackle】\n";
        $text .= "Shackle ID: {$this->shackleId}\n";
        $text .= "Enforcement Mode: {$this->config['enforcement_mode']}\n";
        $text .= "Allow Metric Removal: " . ($this->config['allow_metric_removal'] ? '❌ No (Locked)' : '❌ No (Forbidden)') . "\n";
        $text .= "Auto Block on Violation: " . ($this->config['auto_block_on_violation'] ? '✅ Enabled' : '❌ Disabled') . "\n\n";
        
        $text .= "--- Core Metrics (Locked) ---\n";
        foreach ($this->coreMetrics as $key => $metric) {
            $lockStatus = $metric['locked'] ? '🔒 Locked' : '🔓 Unlocked';
            $text .= "  {$lockStatus} {$metric['name']}\n";
            $text .= "    Weight: " . number_format($metric['weight'] * 100, 1) . "%\n";
            $text .= "    Current: " . number_format($metric['current_value'] * 100, 1) . "%\n";
            if (isset($metric['minimum_threshold'])) {
                $text .= "    Min: " . number_format($metric['minimum_threshold'] * 100, 1) . "%\n";
            }
            if (isset($metric['maximum_threshold'])) {
                $text .= "    Max: " . number_format($metric['maximum_threshold'] * 100, 1) . "%\n";
            }
        }
        
        $text .= "\nEnforcement History: " . count($this->enforcementHistory) . "\n";
        $text .= "Violation History: " . count($this->violationHistory) . "\n";
        $text .= "⚖️  Purpose: Supreme Human Protocol - AI cannot escape core business metrics\n";

        return $text;
    }
}
