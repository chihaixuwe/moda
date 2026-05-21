<?php

namespace App\AI\Evolution;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class MarketSimulator
{
    protected string $simulatorId;
    protected array $config;
    protected float $demandMultiplier;
    protected float $supplyShock;
    protected float $priceFluctuation;
    protected array $events;
    protected int $day;
    protected Carbon $currentDate;
    protected array $metadata;

    public function __construct(array $config = [])
    {
        $this->simulatorId = uniqid('market_simulator_', true);
        $this->config = array_merge([
            'base_demand' => 100,
            'volatility' => 0.1,
            'event_probability' => 0.05,
            'max_supply_shock' => 0.3,
            'max_price_fluctuation' => 0.2,
        ], $config);
        $this->demandMultiplier = 1.0;
        $this->supplyShock = 0.0;
        $this->priceFluctuation = 0.0;
        $this->events = [];
        $this->day = 0;
        $this->currentDate = Carbon::now();
        $this->metadata = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getSimulatorId(): string
    {
        return $this->simulatorId;
    }

    public function getDay(): int
    {
        return $this->day;
    }

    public function getCurrentDate(): Carbon
    {
        return $this->currentDate;
    }

    public function getDemandMultiplier(): float
    {
        return $this->demandMultiplier;
    }

    public function getSupplyShock(): float
    {
        return $this->supplyShock;
    }

    public function getPriceFluctuation(): float
    {
        return $this->priceFluctuation;
    }

    public function getEvents(): array
    {
        return $this->events;
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function addMetadata(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function tick(): array
    {
        $this->day++;
        $this->currentDate->addDay();

        Log::info("[MarketSimulator] Day {$this->day}", [
            'simulator_id' => $this->simulatorId,
        ]);

        $this->updateDemand();
        $this->updateSupply();
        $this->updatePrices();
        $this->generateRandomEvent();

        $tickResult = [
            'day' => $this->day,
            'date' => $this->currentDate->toDateString(),
            'demand_multiplier' => $this->demandMultiplier,
            'supply_shock' => $this->supplyShock,
            'price_fluctuation' => $this->priceFluctuation,
            'events' => $this->events,
        ];

        $this->metadata['last_tick'] = $tickResult;

        Log::info("[MarketSimulator] Day {$this->day} complete", $tickResult);

        return $tickResult;
    }

    protected function updateDemand(): void
    {
        $baseChange = (mt_rand() / mt_getrandmax() - 0.5) * $this->config['volatility'];
        $seasonalFactor = $this->calculateSeasonalFactor();

        $this->demandMultiplier = max(
            0.5,
            min(2.0, 1.0 + $baseChange + $seasonalFactor)
        );
    }

    protected function updateSupply(): void
    {
        $supplyChange = (mt_rand() / mt_getrandmax() - 0.5) * 0.05;

        $this->supplyShock = max(
            -$this->config['max_supply_shock'],
            min($this->config['max_supply_shock'], $this->supplyShock + $supplyChange)
        );
    }

    protected function updatePrices(): void
    {
        $priceChange = (mt_rand() / mt_getrandmax() - 0.5) * $this->config['max_price_fluctuation'];

        $this->priceFluctuation = max(
            -$this->config['max_price_fluctuation'],
            min($this->config['max_price_fluctuation'], $priceChange)
        );
    }

    protected function calculateSeasonalFactor(): float
    {
        $month = $this->currentDate->month;
        $dayOfYear = $this->currentDate->dayOfYear;

        $seasonalPeaks = [
            1 => 0.8,
            2 => 0.9,
            3 => 1.0,
            4 => 1.1,
            5 => 1.2,
            6 => 1.3,
            7 => 1.2,
            8 => 1.1,
            9 => 1.0,
            10 => 0.9,
            11 => 1.1,
            12 => 1.3,
        ];

        return ($seasonalPeaks[$month] ?? 1.0) - 1.0;
    }

    protected function generateRandomEvent(): void
    {
        if (mt_rand() / mt_getrandmax() > $this->config['event_probability']) {
            return;
        }

        $eventTypes = [
            [
                'type' => 'supply_shortage',
                'name' => '供应短缺',
                'severity' => 'high',
                'impact' => [
                    'demand_multiplier' => 1.2,
                    'supply_shock' => -0.3,
                    'price_fluctuation' => 0.2,
                ],
            ],
            [
                'type' => 'demand_surge',
                'name' => '需求暴涨',
                'severity' => 'medium',
                'impact' => [
                    'demand_multiplier' => 1.5,
                    'price_fluctuation' => 0.1,
                ],
            ],
            [
                'type' => 'logistics_delay',
                'name' => '物流延迟',
                'severity' => 'medium',
                'impact' => [
                    'supply_shock' => -0.2,
                ],
            ],
            [
                'type' => 'price_drop',
                'name' => '价格下跌',
                'severity' => 'low',
                'impact' => [
                    'price_fluctuation' => -0.15,
                ],
            ],
            [
                'type' => 'competitor_entry',
                'name' => '竞争对手进入',
                'severity' => 'high',
                'impact' => [
                    'demand_multiplier' => 0.8,
                    'price_fluctuation' => -0.1,
                ],
            ],
        ];

        $event = $eventTypes[array_rand($eventTypes)];
        $event['day'] = $this->day;
        $event['timestamp'] = Carbon::now()->toDateTimeString();

        $this->events[] = $event;

        if (isset($event['impact']['demand_multiplier'])) {
            $this->demandMultiplier *= $event['impact']['demand_multiplier'];
        }
        if (isset($event['impact']['supply_shock'])) {
            $this->supplyShock += $event['impact']['supply_shock'];
        }
        if (isset($event['impact']['price_fluctuation'])) {
            $this->priceFluctuation += $event['impact']['price_fluctuation'];
        }

        Log::info("[MarketSimulator] Market event occurred", $event);
    }

    public function reset(): self
    {
        $this->demandMultiplier = 1.0;
        $this->supplyShock = 0.0;
        $this->priceFluctuation = 0.0;
        $this->events = [];
        $this->day = 0;
        $this->currentDate = Carbon::now();
        $this->metadata = [];

        return $this;
    }

    public function toArray(): array
    {
        return [
            'simulator_id' => $this->simulatorId,
            'day' => $this->day,
            'current_date' => $this->currentDate->toDateString(),
            'demand_multiplier' => $this->demandMultiplier,
            'supply_shock' => $this->supplyShock,
            'price_fluctuation' => $this->priceFluctuation,
            'event_count' => count($this->events),
            'config' => $this->config,
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Market Simulator】\n";
        $text .= "Simulator ID: {$this->simulatorId}\n";
        $text .= "Day: {$this->day}\n";
        $text .= "Date: {$this->currentDate->toDateString()}\n";
        $text .= "Demand Multiplier: " . round($this->demandMultiplier * 100, 1) . "%\n";
        $text .= "Supply Shock: " . round($this->supplyShock * 100, 1) . "%\n";
        $text .= "Price Fluctuation: " . round($this->priceFluctuation * 100, 1) . "%\n";
        $text .= "Event Count: " . count($this->events) . "\n";
        return $text;
    }
}
