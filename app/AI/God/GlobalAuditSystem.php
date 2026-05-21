<?php

namespace App\AI\God;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class GlobalAuditSystem
{
    protected string $systemId;
    protected array $config;
    protected array $logHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->systemId = uniqid('audit_system_', true);
        $this->config = array_merge([
            'enable_rollback' => true,
            'retention_days' => 365,
        ], $config);
        $this->logHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getSystemId(): string
    {
        return $this->systemId;
    }

    public function log(array $decision): array
    {
        Log::info("[GlobalAuditSystem] Starting audit log", [
            'system_id' => $this->systemId,
        ]);

        $logResult = [
            'log_id' => uniqid('audit_log_', true),
            'decision' => $decision,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        $logResult['impact_prediction'] = $this->predictImpact($decision);
        $logResult['risk_score'] = $this->riskScore($decision);
        $logResult['rollback_plan'] = $this->createRollback($decision);

        $logResult['status'] = 'logged';
        $logResult['completed_at'] = Carbon::now()->toDateTimeString();

        $this->logHistory[] = $logResult;
        $this->updatedAt = Carbon::now();

        Log::info("[GlobalAuditSystem] Audit log complete", [
            'log_id' => $logResult['log_id'],
            'risk_score' => $logResult['risk_score'],
        ]);

        return $logResult;
    }

    protected function predictImpact(array $decision): array
    {
        $mode = $decision['mode'] ?? 'stable';
        $growth = $decision['projected_growth'] ?? 0.03;
        $risk = $decision['risk_score'] ?? 0.4;

        return [
            'short_term' => [
                'timeframe' => '0-3 months',
                'gdp_impact' => $growth * 0.3,
                'employment_impact' => $growth * 0.2,
                'risk_exposure' => $risk,
            ],
            'medium_term' => [
                'timeframe' => '3-12 months',
                'gdp_impact' => $growth * 0.7,
                'employment_impact' => $growth * 0.4,
                'risk_exposure' => $risk * 0.9,
            ],
            'long_term' => [
                'timeframe' => '1-5 years',
                'gdp_impact' => $growth * 1.2,
                'employment_impact' => $growth * 0.6,
                'risk_exposure' => $risk * 0.8,
            ],
            'market_sectors_affected' => $this->getAffectedSectors($mode),
        ];
    }

    protected function getAffectedSectors(string $mode): array
    {
        return match ($mode) {
            'aggressive_growth' => ['tech', 'manufacturing', 'logistics'],
            'stable' => ['all_sectors'],
            'risk_reduction' => ['finance', 'supply_chain'],
            'global_expansion' => ['international_trade', 'logistics', 'retail'],
            default => ['all_sectors'],
        };
    }

    protected function riskScore(array $decision): float
    {
        $baseRisk = $decision['risk_score'] ?? 0.4;
        $stability = $decision['stability_score'] ?? 0.5;

        $score = $baseRisk * 0.7 + (1 - $stability) * 0.3;

        return min(0.95, max(0.05, $score));
    }

    protected function createRollback(array $decision): array
    {
        if (!$this->config['enable_rollback']) {
            return [
                'enabled' => false,
                'reason' => 'Rollback disabled in configuration',
            ];
        }

        $mode = $decision['mode'] ?? 'stable';

        $rollbackSteps = match ($mode) {
            'aggressive_growth' => [
                'reduce_market_investment',
                'scale_back_supplier_network',
                'freeze_rnd_spending',
            ],
            'stable' => [
                'revert_inventory_changes',
                'restore_previous_supplier_allocation',
            ],
            'risk_reduction' => [
                'release_strategic_inventory',
                'normalize_debt_levels',
            ],
            'global_expansion' => [
                'pause_new_market_entry',
                'consolidate_regional_operations',
            ],
            default => [],
        };

        return [
            'enabled' => true,
            'steps' => $rollbackSteps,
            'estimated_rollback_time' => '72 hours',
            'rollback_triggers' => [
                'risk_exceeds_0.7',
                'gdp_drop_exceeds_2_percent',
                'supply_chain_failure',
            ],
        ];
    }

    public function getLogHistory(): array
    {
        return $this->logHistory;
    }

    public function getLatestLog(): ?array
    {
        return end($this->logHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'system_id' => $this->systemId,
            'config' => $this->config,
            'log_history_count' => count($this->logHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Global Audit System】\n";
        $text .= "System ID: {$this->systemId}\n";
        $text .= "Rollback Enabled: " . ($this->config['enable_rollback'] ? 'Yes' : 'No') . "\n";
        $text .= "Log History: " . count($this->logHistory) . "\n";

        $latest = $this->getLatestLog();
        if ($latest) {
            $text .= "\nLatest Audit:\n";
            $text .= "  Risk Score: " . ($latest['risk_score'] * 100) . "%\n";
        }

        return $text;
    }
}
