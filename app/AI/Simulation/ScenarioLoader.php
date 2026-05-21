<?php

namespace App\AI\Simulation;

use Illuminate\Support\Collection;

class ScenarioLoader
{
    protected Collection $scenarios;

    public function __construct()
    {
        $this->scenarios = new Collection();
    }

    public static function make(): self
    {
        return new self();
    }

    public function loadAll(): self
    {
        foreach (EventScenarioFactory::all() as $scenario) {
            $this->scenarios->push($scenario);
        }
        return $this;
    }

    public function load(string $scenarioType, array $overrides = []): array
    {
        return EventScenarioFactory::make($scenarioType, $overrides);
    }

    public function loadStockLow(array $overrides = []): array
    {
        return EventScenarioFactory::stockLow($overrides);
    }

    public function loadSalesSpike(array $overrides = []): array
    {
        return EventScenarioFactory::salesSpike($overrides);
    }

    public function loadCashflowRisk(array $overrides = []): array
    {
        return EventScenarioFactory::cashflowRisk($overrides);
    }

    public function loadHotProduct(array $overrides = []): array
    {
        return EventScenarioFactory::hotProduct($overrides);
    }

    public function loadFullCycle(array $overrides = []): array
    {
        return EventScenarioFactory::fullCycle($overrides);
    }

    public function getScenarios(): Collection
    {
        return $this->scenarios;
    }

    public function getScenario(string $scenarioId): ?array
    {
        return $this->scenarios->first(fn($s) => ($s['id'] ?? '') === $scenarioId);
    }

    public function getScenariosByType(string $type): Collection
    {
        return $this->scenarios->filter(fn($s) => ($s['type'] ?? '') === $type)->values();
    }

    public function getScenariosByPriority(string $priority): Collection
    {
        return $this->scenarios->filter(fn($s) => ($s['priority'] ?? '') === $priority)->values();
    }

    public function getHighPriorityScenarios(): Collection
    {
        return $this->scenarios->filter(function ($s) {
            $priority = $s['priority'] ?? '';
            return in_array($priority, ['high', 'urgent', 'critical'], true);
        })->values();
    }

    public function count(): int
    {
        return $this->scenarios->count();
    }

    public function toArray(): array
    {
        return [
            'total_scenarios' => $this->count(),
            'scenarios' => $this->scenarios->toArray(),
        ];
    }

    public function toText(): string
    {
        $text = "【Scenario Loader】\n";
        $text .= "总场景数: {$this->count()}\n";

        if ($this->scenarios->count() > 0) {
            $text .= "\n场景列表:\n";
            foreach ($this->scenarios as $index => $scenario) {
                $num = $index + 1;
                $id = $scenario['id'] ?? 'unknown';
                $name = $scenario['name'] ?? 'Unknown';
                $type = $scenario['type'] ?? 'unknown';
                $priority = $scenario['priority'] ?? 'medium';
                $text .= "\n  [{$num}] {$id}: {$name}\n";
                $text .= "      类型: {$type}\n";
                $text .= "      优先级: {$priority}\n";
            }
        }

        return $text;
    }
}
