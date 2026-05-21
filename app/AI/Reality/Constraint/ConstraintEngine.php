<?php

namespace App\AI\Reality\Constraint;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ConstraintEngine
{
    protected string $engineId;
    protected array $hardConstraints;
    protected array $softConstraints;
    protected array $config;
    protected array $applicationHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('constraint_', true);
        $this->hardConstraints = $this->initializeHardConstraints();
        $this->softConstraints = $this->initializeSoftConstraints();
        $this->config = array_merge([
            'strict_mode' => true,
            'constraint_priority' => 'safety_first',
        ], $config);
        $this->applicationHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    protected function initializeHardConstraints(): array
    {
        return [
            'physics_limits' => [
                'description' => 'Physical laws of the universe',
                'enforced' => true,
                'violation_severity' => 'critical',
            ],
            'market_liquidity_limit' => [
                'description' => 'Maximum market liquidity capacity',
                'max_liquidity' => 1000000000000,
                'enforced' => true,
                'violation_severity' => 'high',
            ],
            'supply_chain_capacity' => [
                'description' => 'Maximum supply chain throughput',
                'max_throughput' => 1000000,
                'enforced' => true,
                'violation_severity' => 'high',
            ],
            'resource_conservation' => [
                'description' => 'Resource cannot be created or destroyed',
                'enforced' => true,
                'violation_severity' => 'critical',
            ],
        ];
    }

    protected function initializeSoftConstraints(): array
    {
        return [
            'regulation' => [
                'description' => 'Regulatory and legal constraints',
                'enforced' => true,
                'violation_severity' => 'medium',
            ],
            'political_risk' => [
                'description' => 'Political stability constraints',
                'max_risk' => 0.5,
                'enforced' => true,
                'violation_severity' => 'medium',
            ],
            'human_behavior_noise' => [
                'description' => 'Unpredictable human behavior',
                'noise_level' => 0.1,
                'enforced' => false,
                'violation_severity' => 'low',
            ],
            'social_stability' => [
                'description' => 'Social stability constraints',
                'min_stability' => 0.3,
                'enforced' => true,
                'violation_severity' => 'high',
            ],
        ];
    }

    public function getEngineId(): string
    {
        return $this->engineId;
    }

    public function apply(array $state, array $causality): array
    {
        Log::info("[ConstraintEngine] Applying constraints", [
            'engine_id' => $this->engineId,
        ]);

        $result = [
            'application_id' => uniqid('constraint_app_', true),
            'applied_at' => Carbon::now()->toDateTimeString(),
            'hard_constraints' => [],
            'soft_constraints' => [],
            'violations' => [],
            'adjustments' => [],
            'feasible' => true,
        ];

        $result['hard_constraints'] = $this->checkHardConstraints($state, $causality);
        $result['soft_constraints'] = $this->checkSoftConstraints($state, $causality);

        $result['violations'] = array_merge(
            $result['hard_constraints']['violations'] ?? [],
            $result['soft_constraints']['violations'] ?? []
        );

        if (!empty($result['violations'])) {
            $result['adjustments'] = $this->generateAdjustments($state, $causality, $result['violations']);
            $result['feasible'] = empty($result['hard_constraints']['violations'] ?? []);
        }

        $this->applicationHistory[] = $result;
        $this->updatedAt = Carbon::now();

        Log::info("[ConstraintEngine] Constraints applied", [
            'application_id' => $result['application_id'],
            'feasible' => $result['feasible'],
            'violations' => count($result['violations']),
        ]);

        return $result;
    }

    protected function checkHardConstraints(array $state, array $causality): array
    {
        $checks = [];
        $violations = [];

        foreach ($this->hardConstraints as $name => $constraint) {
            $check = [
                'name' => $name,
                'description' => $constraint['description'],
                'satisfied' => true,
                'severity' => $constraint['violation_severity'],
            ];

            if ($name === 'market_liquidity_limit') {
                $liquidity = $state['capital_layer']['market_liquidity'] ?? 0.8;
                $check['current_value'] = $liquidity;
                $check['limit'] = $constraint['max_liquidity'];
                
                if ($liquidity < 0.2) {
                    $check['satisfied'] = false;
                    $violations[] = [
                        'type' => 'hard',
                        'constraint' => $name,
                        'reason' => 'Market liquidity critically low',
                        'severity' => $constraint['violation_severity'],
                    ];
                }
            }

            if ($name === 'supply_chain_capacity') {
                $throughput = $state['industrial_layer']['manufacturing_output'] ?? 100.0;
                $check['current_value'] = $throughput;
                $check['limit'] = $constraint['max_throughput'];
                
                if ($throughput > $constraint['max_throughput'] * 0.95) {
                    $check['satisfied'] = false;
                    $violations[] = [
                        'type' => 'hard',
                        'constraint' => $name,
                        'reason' => 'Supply chain near capacity',
                        'severity' => $constraint['violation_severity'],
                    ];
                }
            }

            $checks[$name] = $check;
        }

        return [
            'checks' => $checks,
            'violations' => $violations,
        ];
    }

    protected function checkSoftConstraints(array $state, array $causality): array
    {
        $checks = [];
        $violations = [];

        foreach ($this->softConstraints as $name => $constraint) {
            $check = [
                'name' => $name,
                'description' => $constraint['description'],
                'satisfied' => true,
                'severity' => $constraint['violation_severity'],
            ];

            if ($name === 'social_stability') {
                $stability = $state['social_layer']['social_stability'] ?? 0.8;
                $check['current_value'] = $stability;
                $check['limit'] = $constraint['min_stability'];
                
                if ($stability < $constraint['min_stability']) {
                    $check['satisfied'] = false;
                    $violations[] = [
                        'type' => 'soft',
                        'constraint' => $name,
                        'reason' => 'Social stability below minimum',
                        'severity' => $constraint['violation_severity'],
                    ];
                }
            }

            if ($name === 'political_risk') {
                $risk = $state['risk_layer']['geopolitical_risk'] ?? 0.1;
                $check['current_value'] = $risk;
                $check['limit'] = $constraint['max_risk'];
                
                if ($risk > $constraint['max_risk']) {
                    $check['satisfied'] = false;
                    $violations[] = [
                        'type' => 'soft',
                        'constraint' => $name,
                        'reason' => 'Political risk exceeds limit',
                        'severity' => $constraint['violation_severity'],
                    ];
                }
            }

            $checks[$name] = $check;
        }

        return [
            'checks' => $checks,
            'violations' => $violations,
        ];
    }

    protected function generateAdjustments(array $state, array $causality, array $violations): array
    {
        $adjustments = [];

        foreach ($violations as $violation) {
            if ($violation['constraint'] === 'market_liquidity_limit') {
                $adjustments[] = [
                    'type' => 'liquidity_injection',
                    'priority' => 'critical',
                    'description' => 'Inject liquidity to stabilize market',
                    'magnitude' => 0.3,
                ];
            }

            if ($violation['constraint'] === 'social_stability') {
                $adjustments[] = [
                    'type' => 'stability_measures',
                    'priority' => 'high',
                    'description' => 'Implement social stability measures',
                    'magnitude' => 0.2,
                ];
            }

            if ($violation['constraint'] === 'supply_chain_capacity') {
                $adjustments[] = [
                    'type' => 'supply_chain_expansion',
                    'priority' => 'high',
                    'description' => 'Expand supply chain capacity',
                    'magnitude' => 0.15,
                ];
            }
        }

        return $adjustments;
    }

    public function getApplicationHistory(): array
    {
        return $this->applicationHistory;
    }

    public function getLatestApplication(): ?array
    {
        return end($this->applicationHistory) ?: null;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'hard_constraints' => $this->hardConstraints,
            'soft_constraints' => $this->softConstraints,
            'config' => $this->config,
            'application_history_count' => count($this->applicationHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Constraint Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Hard Constraints: " . count($this->hardConstraints) . "\n";
        $text .= "Soft Constraints: " . count($this->softConstraints) . "\n";
        $text .= "Application History: " . count($this->applicationHistory) . "\n";

        $latest = $this->getLatestApplication();
        if ($latest) {
            $text .= "\nLatest Application:\n";
            $text .= "  Feasible: " . ($latest['feasible'] ? 'Yes' : 'No') . "\n";
            $text .= "  Violations: " . count($latest['violations']) . "\n";
            $text .= "  Adjustments: " . count($latest['adjustments']) . "\n";
        }

        return $text;
    }
}
