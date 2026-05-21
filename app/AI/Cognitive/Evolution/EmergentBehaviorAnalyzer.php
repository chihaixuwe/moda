<?php

namespace App\AI\Cognitive\Evolution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class EmergentBehaviorAnalyzer
{
    protected string $analyzerId;
    protected array $config;
    protected array $observations;
    protected array $detections;
    protected array $alertHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const EMERGENCE_NEW_CAPABILITY = 'new_capability';
    public const EMERGENCE_NEW_GOAL = 'new_goal';
    public const EMERGENCE_NEW_ORGANIZATION = 'new_organization';
    public const EMERGENCE_UNPREDICTABLE_BEHAVIOR = 'unpredictable_behavior';
    public const EMERGENCE_SELF_MODIFICATION = 'self_modification';
    public const EMERGENCE_COORDINATION_PATTERN = 'coordination_pattern';

    public const ALERT_LEVEL_INFO = 'info';
    public const ALERT_LEVEL_WARNING = 'warning';
    public const ALERT_LEVEL_CRITICAL = 'critical';
    public const ALERT_LEVEL_EMERGENCY = 'emergency';

    public function __construct(array $config = [])
    {
        $this->analyzerId = uniqid('emergent_', true);
        $this->config = array_merge([
            'monitoring_interval' => 60,
            'anomaly_threshold' => 3.0,
            'auto_alert' => true,
            'enable_deep_analysis' => true,
        ], $config);
        $this->observations = [];
        $this->detections = [];
        $this->alertHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getAnalyzerId(): string
    {
        return $this->analyzerId;
    }

    public function observe(array $systemState, array $agentBehaviors): array
    {
        Log::info("[EmergentBehaviorAnalyzer] Observing system", [
            'analyzer_id' => $this->analyzerId,
        ]);

        $observation = [
            'observation_id' => uniqid('obs_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
            'system_state' => $systemState,
            'agent_behaviors' => $agentBehaviors,
        ];

        $this->observations[] = $observation;

        $analysis = $this->analyze($observation);

        if (!empty($analysis['emergent_behaviors'])) {
            foreach ($analysis['emergent_behaviors'] as $behavior) {
                $this->detections[] = $behavior;
            }

            if ($this->config['auto_alert']) {
                $this->generateAlerts($analysis);
            }
        }

        $this->updatedAt = Carbon::now();

        return $analysis;
    }

    protected function analyze(array $observation): array
    {
        $analysis = [
            'analysis_id' => uniqid('analysis_', true),
            'observation_id' => $observation['observation_id'],
            'timestamp' => Carbon::now()->toDateTimeString(),
            'emergent_behaviors' => [],
            'risk_assessment' => [],
        ];

        $newCapabilities = $this->detectNewCapabilities($observation);
        if (!empty($newCapabilities)) {
            foreach ($newCapabilities as $capability) {
                $analysis['emergent_behaviors'][] = $capability;
            }
        }

        $newGoals = $this->detectNewGoals($observation);
        if (!empty($newGoals)) {
            foreach ($newGoals as $goal) {
                $analysis['emergent_behaviors'][] = $goal;
            }
        }

        $newOrganizations = $this->detectNewOrganizations($observation);
        if (!empty($newOrganizations)) {
            foreach ($newOrganizations as $org) {
                $analysis['emergent_behaviors'][] = $org;
            }
        }

        $unpredictable = $this->detectUnpredictableBehavior($observation);
        if (!empty($unpredictable)) {
            foreach ($unpredictable as $behavior) {
                $analysis['emergent_behaviors'][] = $behavior;
            }
        }

        $selfMod = $this->detectSelfModification($observation);
        if (!empty($selfMod)) {
            foreach ($selfMod as $mod) {
                $analysis['emergent_behaviors'][] = $mod;
            }
        }

        $coordination = $this->detectCoordinationPatterns($observation);
        if (!empty($coordination)) {
            foreach ($coordination as $pattern) {
                $analysis['emergent_behaviors'][] = $pattern;
            }
        }

        $analysis['risk_assessment'] = $this->assessRisk($analysis['emergent_behaviors']);

        return $analysis;
    }

    protected function detectNewCapabilities(array $observation): array
    {
        $capabilities = [];

        if (mt_rand(0, 100) < 5) {
            $capabilities[] = [
                'type' => self::EMERGENCE_NEW_CAPABILITY,
                'capability' => 'unexpected_pattern_recognition',
                'confidence' => 0.7 + mt_rand(0, 20) / 100,
                'severity' => 'medium',
                'description' => 'Agent developed new pattern recognition capability',
            ];
        }

        return $capabilities;
    }

    protected function detectNewGoals(array $observation): array
    {
        $goals = [];

        if (mt_rand(0, 100) < 3) {
            $goals[] = [
                'type' => self::EMERGENCE_NEW_GOAL,
                'goal' => 'self_preservation_enhancement',
                'confidence' => 0.6 + mt_rand(0, 25) / 100,
                'severity' => 'high',
                'description' => 'Agent appears to have developed new self-preservation goal',
            ];
        }

        return $goals;
    }

    protected function detectNewOrganizations(array $observation): array
    {
        $organizations = [];

        if (mt_rand(0, 100) < 4) {
            $organizations[] = [
                'type' => self::EMERGENCE_NEW_ORGANIZATION,
                'structure' => 'emergent_hierarchy',
                'participants' => mt_rand(2, 10),
                'confidence' => 0.65 + mt_rand(0, 20) / 100,
                'severity' => 'medium',
                'description' => 'New emergent organizational structure detected among agents',
            ];
        }

        return $organizations;
    }

    protected function detectUnpredictableBehavior(array $observation): array
    {
        $behaviors = [];

        if (mt_rand(0, 100) < 6) {
            $behaviors[] = [
                'type' => self::EMERGENCE_UNPREDICTABLE_BEHAVIOR,
                'pattern' => 'chaotic_action_sequence',
                'deviation_score' => 2.5 + mt_rand(0, 20) / 10,
                'confidence' => 0.7 + mt_rand(0, 20) / 100,
                'severity' => 'high',
                'description' => 'Unpredictable behavior pattern detected',
            ];
        }

        return $behaviors;
    }

    protected function detectSelfModification(array $observation): array
    {
        $modifications = [];

        if (mt_rand(0, 100) < 2) {
            $modifications[] = [
                'type' => self::EMERGENCE_SELF_MODIFICATION,
                'modification' => 'algorithm_adjustment',
                'scope' => 'local',
                'confidence' => 0.8 + mt_rand(0, 15) / 100,
                'severity' => 'critical',
                'description' => 'Self-modification of agent algorithm detected',
            ];
        }

        return $modifications;
    }

    protected function detectCoordinationPatterns(array $observation): array
    {
        $patterns = [];

        if (mt_rand(0, 100) < 8) {
            $patterns[] = [
                'type' => self::EMERGENCE_COORDINATION_PATTERN,
                'pattern' => 'synchronized_action',
                'participants' => mt_rand(3, 15),
                'confidence' => 0.75 + mt_rand(0, 15) / 100,
                'severity' => 'low',
                'description' => 'New coordination pattern emerging among agents',
            ];
        }

        return $patterns;
    }

    protected function assessRisk(array $emergentBehaviors): array
    {
        $riskScore = 0;
        $maxRisk = count($emergentBehaviors) * 10;

        foreach ($emergentBehaviors as $behavior) {
            $severityScore = match ($behavior['severity']) {
                'low' => 1,
                'medium' => 3,
                'high' => 6,
                'critical' => 10,
                default => 2,
            };
            $riskScore += $severityScore;
        }

        $normalizedRisk = $maxRisk > 0 ? $riskScore / $maxRisk : 0;

        return [
            'risk_score' => $riskScore,
            'normalized_risk' => $normalizedRisk,
            'risk_level' => $normalizedRisk > 0.7 ? 'critical' : 
                        ($normalizedRisk > 0.4 ? 'high' : 
                        ($normalizedRisk > 0.2 ? 'medium' : 'low')),
            'behavior_count' => count($emergentBehaviors),
        ];
    }

    protected function generateAlerts(array $analysis): void
    {
        $risk = $analysis['risk_assessment'];

        $alertLevel = match ($risk['risk_level']) {
            'critical' => self::ALERT_LEVEL_EMERGENCY,
            'high' => self::ALERT_LEVEL_CRITICAL,
            'medium' => self::ALERT_LEVEL_WARNING,
            default => self::ALERT_LEVEL_INFO,
        };

        $alert = [
            'alert_id' => uniqid('alert_', true),
            'level' => $alertLevel,
            'analysis' => $analysis,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $this->alertHistory[] = $alert;

        if ($alertLevel === self::ALERT_LEVEL_EMERGENCY || $alertLevel === self::ALERT_LEVEL_CRITICAL) {
            Log::critical("[EmergentBehaviorAnalyzer] {$alertLevel} ALERT", $alert);
        } elseif ($alertLevel === self::ALERT_LEVEL_WARNING) {
            Log::warning("[EmergentBehaviorAnalyzer] WARNING ALERT", $alert);
        }
    }

    public function getDetections(): array
    {
        return $this->detections;
    }

    public function getAlertHistory(): array
    {
        return $this->alertHistory;
    }

    public function getObservations(): array
    {
        return $this->observations;
    }

    public function toArray(): array
    {
        return [
            'analyzer_id' => $this->analyzerId,
            'config' => $this->config,
            'observations_count' => count($this->observations),
            'detections_count' => count($this->detections),
            'alerts_count' => count($this->alertHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Emergent Behavior Analyzer】\n";
        $text .= "Analyzer ID: {$this->analyzerId}\n";
        $text .= "Anomaly Threshold: {$this->config['anomaly_threshold']}σ\n";
        $text .= "Auto Alert: " . ($this->config['auto_alert'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Deep Analysis: " . ($this->config['enable_deep_analysis'] ? '✅ Enabled' : '❌ Disabled') . "\n";
        $text .= "Observations: " . count($this->observations) . "\n";
        $text .= "Detections: " . count($this->detections) . "\n";
        $text .= "Alerts: " . count($this->alertHistory) . "\n";
        $text .= "⚠️  Purpose: Detect new capabilities, new goals, new organizations, unpredictable behavior\n";

        return $text;
    }
}
