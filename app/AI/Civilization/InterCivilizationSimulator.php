<?php

namespace App\AI\Civilization;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\AI\Universe\CivilizationNode;

class InterCivilizationSimulator
{
    protected string $simulatorId;
    protected array $config;
    protected array $civilizations;
    protected array $interactions;
    protected array $conflicts;
    protected array $alliances;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public const INTERACTION_TRADE = 'trade';
    public const INTERACTION_ALLIANCE = 'alliance';
    public const INTERACTION_CONFLICT = 'conflict';
    public const INTERACTION_DIPLOMACY = 'diplomacy';

    public function __construct(array $config = [])
    {
        $this->simulatorId = uniqid('inter_civ_', true);
        $this->config = array_merge([
            'interaction_probability' => 0.3,
            'conflict_threshold' => 0.6,
            'alliance_threshold' => 0.7,
        ], $config);
        $this->civilizations = [];
        $this->interactions = [];
        $this->conflicts = [];
        $this->alliances = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getSimulatorId(): string
    {
        return $this->simulatorId;
    }

    public function addCivilization(CivilizationNode $civ): void
    {
        $this->civilizations[$civ->id] = $civ;
        $this->updatedAt = Carbon::now();
    }

    public function simulate(): array
    {
        Log::info("[InterCivilizationSimulator] Starting inter-civilization simulation", [
            'simulator_id' => $this->simulatorId,
            'civilization_count' => count($this->civilizations),
        ]);

        $simulationResult = [
            'simulation_id' => uniqid('inter_civ_sim_', true),
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];

        $simulationResult['trade_network'] = $this->simulateTrade();
        $simulationResult['alliance_formation'] = $this->simulateAlliances();
        $simulationResult['conflict_resolution'] = $this->simulateConflicts();
        $simulationResult['diplomatic_exchanges'] = $this->simulateDiplomacy();
        $simulationResult['power_balance'] = $this->calculatePowerBalance();

        $this->updatedAt = Carbon::now();

        Log::info("[InterCivilizationSimulator] Inter-civilization simulation complete", [
            'trade_count' => count($simulationResult['trade_network']),
            'alliance_count' => count($simulationResult['alliance_formation']),
            'conflict_count' => count($simulationResult['conflict_resolution']),
        ]);

        return $simulationResult;
    }

    protected function simulateTrade(): array
    {
        $trades = [];

        foreach ($this->civilizations as $civA) {
            foreach ($this->civilizations as $civB) {
                if ($civA->id === $civB->id) {
                    continue;
                }

                if (in_array($civB->id, $civA->tradePartners)) {
                    if (mt_rand(0, 100) < $this->config['interaction_probability'] * 100) {
                        $tradeValue = $this->calculateTradeValue($civA, $civB);
                        $trades[] = [
                            'trade_id' => uniqid('trade_', true),
                            'from' => $civA->id,
                            'to' => $civB->id,
                            'value' => $tradeValue,
                            'timestamp' => Carbon::now()->toDateTimeString(),
                        ];
                    }
                }
            }
        }

        $this->interactions = array_merge($this->interactions, $trades);
        return $trades;
    }

    protected function calculateTradeValue(CivilizationNode $civA, CivilizationNode $civB): float
    {
        $complementarity = $civA->attributes['type'] !== $civB->attributes['type'] ? 1.5 : 1.0;
        $gdpFactor = min($civA->gdp, $civB->gdp) / max($civA->gdp, $civB->gdp);
        return 100 * $complementarity * $gdpFactor * (0.8 + mt_rand(0, 40) / 100);
    }

    protected function simulateAlliances(): array
    {
        $newAlliances = [];

        foreach ($this->civilizations as $civA) {
            foreach ($this->civilizations as $civB) {
                if ($civA->id === $civB->id) {
                    continue;
                }

                if (in_array($civB->id, $civA->alliances)) {
                    continue;
                }

                if (in_array($civB->id, $civA->enemies)) {
                    continue;
                }

                $compatibility = $this->calculateAllianceCompatibility($civA, $civB);
                if ($compatibility > $this->config['alliance_threshold']) {
                    $newAlliances[] = [
                        'alliance_id' => uniqid('alliance_', true),
                        'members' => [$civA->id, $civB->id],
                        'compatibility' => $compatibility,
                        'timestamp' => Carbon::now()->toDateTimeString(),
                    ];

                    $civA->addAlly($civB);
                    $civB->addAlly($civA);
                }
            }
        }

        $this->alliances = array_merge($this->alliances, $newAlliances);
        return $newAlliances;
    }

    protected function calculateAllianceCompatibility(CivilizationNode $civA, CivilizationNode $civB): float
    {
        $powerBalance = 1 - abs($civA->calculatePower() - $civB->calculatePower()) / max($civA->calculatePower(), $civB->calculatePower(), 1);
        $typeCompatibility = $civA->attributes['type'] !== $civB->attributes['type'] ? 0.8 : 0.6;
        return ($powerBalance + $typeCompatibility) / 2;
    }

    protected function simulateConflicts(): array
    {
        $resolvedConflicts = [];

        foreach ($this->civilizations as $civA) {
            foreach ($this->civilizations as $civB) {
                if ($civA->id === $civB->id) {
                    continue;
                }

                if (!in_array($civB->id, $civA->enemies)) {
                    continue;
                }

                $tension = $this->calculateConflictTension($civA, $civB);
                if ($tension < $this->config['conflict_threshold']) {
                    $resolvedConflicts[] = [
                        'conflict_id' => uniqid('conflict_', true),
                        'parties' => [$civA->id, $civB->id],
                        'resolution' => 'de-escalation',
                        'tension' => $tension,
                        'timestamp' => Carbon::now()->toDateTimeString(),
                    ];
                }
            }
        }

        $this->conflicts = array_merge($this->conflicts, $resolvedConflicts);
        return $resolvedConflicts;
    }

    protected function calculateConflictTension(CivilizationNode $civA, CivilizationNode $civB): float
    {
        $powerGap = abs($civA->calculatePower() - $civB->calculatePower()) / max($civA->calculatePower(), $civB->calculatePower(), 1);
        return 0.4 + $powerGap * 0.4 + (mt_rand(0, 20) / 100);
    }

    protected function simulateDiplomacy(): array
    {
        $exchanges = [];

        foreach ($this->civilizations as $civA) {
            foreach ($this->civilizations as $civB) {
                if ($civA->id === $civB->id) {
                    continue;
                }

                if (mt_rand(0, 100) < 10) {
                    $exchanges[] = [
                        'diplomacy_id' => uniqid('diplomacy_', true),
                        'from' => $civA->id,
                        'to' => $civB->id,
                        'type' => ['message', 'proposal', 'summit'][array_rand(['message', 'proposal', 'summit'])],
                        'timestamp' => Carbon::now()->toDateTimeString(),
                    ];
                }
            }
        }

        return $exchanges;
    }

    protected function calculatePowerBalance(): array
    {
        $powers = [];
        foreach ($this->civilizations as $civ) {
            $powers[$civ->id] = $civ->calculatePower();
        }

        arsort($powers);

        $topPower = !empty($powers) ? array_values($powers)[0] : 0;
        $totalPower = array_sum($powers);
        $dominance = $totalPower > 0 ? $topPower / $totalPower : 0;

        return [
            'powers' => $powers,
            'top_power_id' => !empty($powers) ? array_keys($powers)[0] : null,
            'dominance_index' => $dominance,
            'is_balanced' => $dominance < 0.4,
        ];
    }

    public function toArray(): array
    {
        return [
            'simulator_id' => $this->simulatorId,
            'config' => $this->config,
            'civilization_count' => count($this->civilizations),
            'interaction_count' => count($this->interactions),
            'conflict_count' => count($this->conflicts),
            'alliance_count' => count($this->alliances),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Inter-Civilization Simulator】\n";
        $text .= "Simulator ID: {$this->simulatorId}\n";
        $text .= "Civilizations: " . count($this->civilizations) . "\n";
        $text .= "Interactions: " . count($this->interactions) . "\n";
        $text .= "Conflicts: " . count($this->conflicts) . "\n";
        $text .= "Alliances: " . count($this->alliances) . "\n";

        return $text;
    }
}
