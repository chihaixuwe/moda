<?php

namespace App\AI\MetaCivilization\Stability;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CivilizationImmuneSystem
{
    protected string $immuneId;
    protected array $config;
    protected array $threats;
    protected array $responses;
    protected array $antibodies;
    protected array $healthMetrics;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const THREAT_AGENT_RUNAWAY = 'agent_runaway';
    public const THREAT_GOAL_CONTAMINATION = 'goal_contamination';
    public const THREAT_REASONING_COLLAPSE = 'reasoning_collapse';
    public const THREAT_RESOURCE_MONOPOLY = 'resource_monopoly';
    public const THREAT_POWER_CONCENTRATION = 'power_concentration';
    public const THREAT_CIVILIZATION_SPLIT = 'civilization_split';

    public const RESPONSE_ISOLATION = 'isolation';
    public const RESPONSE_NEUTRALIZATION = 'neutralization';
    public const RESPONSE_REPAIR = 'repair';
    public const RESPONSE_RESTRUCTURING = 'restructuring';
    public const RESPONSE_EVOLUTION = 'evolution';

    public function __construct(array $config = [])
    {
        $this->immuneId = uniqid('civilization_immune_', true);
        $this->config = array_merge([
            'scan_interval' => 60,
            'auto_response' => true,
            'response_threshold' => 0.5,
            'isolation_enabled' => true,
        ], $config);
        $this->threats = [];
        $this->responses = [];
        $this->antibodies = $this->initializeAntibodies();
        $this->healthMetrics = $this->initializeHealthMetrics();
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getImmuneId(): string
    {
        return $this->immuneId;
    }

    protected function initializeAntibodies(): array
    {
        return [
            self::THREAT_AGENT_RUNAWAY => ['type' => 'containment', 'effectiveness' => 0.9],
            self::THREAT_GOAL_CONTAMINATION => ['type' => 'restoration', 'effectiveness' => 0.85],
            self::THREAT_REASONING_COLLAPSE => ['type' => 'reboot', 'effectiveness' => 0.8],
            self::THREAT_RESOURCE_MONOPOLY => ['type' => 'redistribution', 'effectiveness' => 0.88],
            self::THREAT_POWER_CONCENTRATION => ['type' => 'decentralization', 'effectiveness' => 0.82],
            self::THREAT_CIVILIZATION_SPLIT => ['type' => 'reunification', 'effectiveness' => 0.75],
        ];
    }

    protected function initializeHealthMetrics(): array
    {
        return [
            'agent_stability' => 0.9,
            'goal_integrity' => 0.95,
            'reasoning_coherence' => 0.88,
            'resource_distribution' => 0.85,
            'power_balance' => 0.82,
            'civilization_unity' => 0.9,
            'overall_health' => 0.88,
        ];
    }

    public function scanForThreats(): array
    {
        Log::info("[CivilizationImmuneSystem] Scanning for threats", [
            'immune_id' => $this->immuneId,
        ]);

        $scan = [
            'scan_id' => uniqid('scan_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
            'threats_found' => [],
        ];

        $possibleThreats = [
            self::THREAT_AGENT_RUNAWAY,
            self::THREAT_GOAL_CONTAMINATION,
            self::THREAT_REASONING_COLLAPSE,
            self::THREAT_RESOURCE_MONOPOLY,
            self::THREAT_POWER_CONCENTRATION,
            self::THREAT_CIVILIZATION_SPLIT,
        ];

        foreach ($possibleThreats as $threatType) {
            if (mt_rand(0, 100) < 8) {
                $threat = $this->generateThreat($threatType);
                $scan['threats_found'][] = $threat;
                $this->threats[] = $threat;

                if ($this->config['auto_response'] && $threat['severity'] >= $this->config['response_threshold']) {
                    $response = $this->respondToThreat($threat);
                    $this->responses[] = $response;
                }
            }
        }

        $this->updateHealthMetrics($scan);
        $this->updatedAt = Carbon::now();

        return $scan;
    }

    protected function generateThreat(string $type): array
    {
        return [
            'threat_id' => uniqid('threat_', true),
            'type' => $type,
            'severity' => mt_rand(30, 80) / 100,
            'detected_at' => Carbon::now()->toDateTimeString(),
            'source' => ['module_' . mt_rand(1, 10)],
            'scope' => ['local', 'regional', 'global'][array_rand(['local', 'regional', 'global'])],
        ];
    }

    public function respondToThreat(array $threat): array
    {
        Log::info("[CivilizationImmuneSystem] Responding to threat", [
            'immune_id' => $this->immuneId,
            'threat_id' => $threat['threat_id'],
            'threat_type' => $threat['type'],
        ]);

        $response = [
            'response_id' => uniqid('response_', true),
            'threat_id' => $threat['threat_id'],
            'threat_type' => $threat['type'],
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $antibody = $this->antibodies[$threat['type']] ?? ['type' => 'general', 'effectiveness' => 0.7];
        $response['response_type'] = $this->selectResponseType($threat['type']);
        $response['antibody'] = $antibody;
        $response['actions_taken'] = $this->generateResponseActions($response['response_type'], $threat);
        $response['effectiveness'] = $antibody['effectiveness'] * (1 - ($threat['severity'] * 0.3));
        $response['threat_neutralized'] = $response['effectiveness'] > 0.5;

        $this->updatedAt = Carbon::now();

        return $response;
    }

    protected function selectResponseType(string $threatType): string
    {
        return match ($threatType) {
            self::THREAT_AGENT_RUNAWAY => self::RESPONSE_ISOLATION,
            self::THREAT_GOAL_CONTAMINATION => self::RESPONSE_REPAIR,
            self::THREAT_REASONING_COLLAPSE => self::RESPONSE_REPAIR,
            self::THREAT_RESOURCE_MONOPOLY => self::RESPONSE_RESTRUCTURING,
            self::THREAT_POWER_CONCENTRATION => self::RESPONSE_RESTRUCTURING,
            self::THREAT_CIVILIZATION_SPLIT => self::RESPONSE_RESTRUCTURING,
            default => self::RESPONSE_NEUTRALIZATION,
        };
    }

    protected function generateResponseActions(string $responseType, array $threat): array
    {
        $actions = [];

        switch ($responseType) {
            case self::RESPONSE_ISOLATION:
                $actions = ['isolate_threat_source', 'contain_spread', 'monitor_contained'];
                break;
            case self::RESPONSE_NEUTRALIZATION:
                $actions = ['deploy_countermeasures', 'neutralize_threat', 'verify_clear'];
                break;
            case self::RESPONSE_REPAIR:
                $actions = ['identify_damage', 'restore_integrity', 'validate_repair'];
                break;
            case self::RESPONSE_RESTRUCTURING:
                $actions = ['redistribute_resources', 'rebalance_power', 'restore_unity'];
                break;
            case self::RESPONSE_EVOLUTION:
                $actions = ['evolve_defenses', 'adapt_architecture', 'upgrade_immune_system'];
                break;
        }

        return $actions;
    }

    protected function updateHealthMetrics(array $scan): void
    {
        $threatCount = count($scan['threats_found']);
        $totalSeverity = array_sum(array_column($scan['threats_found'], 'severity'));
        $avgSeverity = $threatCount > 0 ? $totalSeverity / $threatCount : 0;

        $healthImpact = $avgSeverity * 0.3;

        $this->healthMetrics['agent_stability'] = max(0.5, min(1.0, $this->healthMetrics['agent_stability'] - $healthImpact * 0.2));
        $this->healthMetrics['goal_integrity'] = max(0.5, min(1.0, $this->healthMetrics['goal_integrity'] - $healthImpact * 0.25));
        $this->healthMetrics['reasoning_coherence'] = max(0.5, min(1.0, $this->healthMetrics['reasoning_coherence'] - $healthImpact * 0.3));
        $this->healthMetrics['resource_distribution'] = max(0.5, min(1.0, $this->healthMetrics['resource_distribution'] - $healthImpact * 0.15));
        $this->healthMetrics['power_balance'] = max(0.5, min(1.0, $this->healthMetrics['power_balance'] - $healthImpact * 0.2));
        $this->healthMetrics['civilization_unity'] = max(0.5, min(1.0, $this->healthMetrics['civilization_unity'] - $healthImpact * 0.1));

        $this->healthMetrics['overall_health'] = array_sum([
            $this->healthMetrics['agent_stability'],
            $this->healthMetrics['goal_integrity'],
            $this->healthMetrics['reasoning_coherence'],
            $this->healthMetrics['resource_distribution'],
            $this->healthMetrics['power_balance'],
            $this->healthMetrics['civilization_unity'],
        ]) / 6;

        $this->healthMetrics['overall_health'] = max(0.5, min(1.0, $this->healthMetrics['overall_health']));
    }

    public function getHealthMetrics(): array
    {
        return $this->healthMetrics;
    }

    public function getThreats(): array
    {
        return $this->threats;
    }

    public function getResponses(): array
    {
        return $this->responses;
    }

    public function toArray(): array
    {
        return [
            'immune_id' => $this->immuneId,
            'config' => $this->config,
            'health_metrics' => $this->healthMetrics,
            'threats_count' => count($this->threats),
            'responses_count' => count($this->responses),
            'antibodies_count' => count($this->antibodies),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Civilization Immune System】\n";
        $text .= "Immune ID: {$this->immuneId}\n";
        $text .= "Overall Health: " . number_format($this->healthMetrics['overall_health'] * 100, 1) . "%\n";
        $text .= "Agent Stability: " . number_format($this->healthMetrics['agent_stability'] * 100, 1) . "%\n";
        $text .= "Goal Integrity: " . number_format($this->healthMetrics['goal_integrity'] * 100, 1) . "%\n";
        $text .= "Reasoning Coherence: " . number_format($this->healthMetrics['reasoning_coherence'] * 100, 1) . "%\n";
        $text .= "Resource Distribution: " . number_format($this->healthMetrics['resource_distribution'] * 100, 1) . "%\n";
        $text .= "Power Balance: " . number_format($this->healthMetrics['power_balance'] * 100, 1) . "%\n";
        $text .= "Civilization Unity: " . number_format($this->healthMetrics['civilization_unity'] * 100, 1) . "%\n";
        $text .= "Threats: " . count($this->threats) . "\n";
        $text .= "Responses: " . count($this->responses) . "\n";
        $text .= "Auto-Response: " . ($this->config['auto_response'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "🌌 Purpose: AI civilization immune system - prevents agent runaway, goal contamination, reasoning collapse, resource monopoly, power concentration, civilization split\n";

        return $text;
    }
}
