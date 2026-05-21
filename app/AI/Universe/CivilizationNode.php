<?php

namespace App\AI\Universe;

use Carbon\Carbon;

class CivilizationNode
{
    public string $id;
    public string $name;
    public float $gdp;
    public float $techLevel;
    public float $militaryPower;
    public float $resourceAccess;
    public float $stability;
    public array $tradePartners;
    public array $alliances;
    public array $enemies;
    public array $attributes;
    public Carbon $createdAt;
    public Carbon $updatedAt;

    public const CIV_TYPE_MANUFACTURING = 'manufacturing';
    public const CIV_TYPE_INNOVATION = 'innovation';
    public const CIV_TYPE_RESOURCE = 'resource';
    public const CIV_TYPE_TRADE = 'trade';

    public function __construct(
        string $name,
        float $gdp = 100.0,
        float $techLevel = 1.0,
        string $type = self::CIV_TYPE_MANUFACTURING
    ) {
        $this->id = uniqid('civ_', true);
        $this->name = $name;
        $this->gdp = $gdp;
        $this->techLevel = $techLevel;
        $this->militaryPower = 50.0;
        $this->resourceAccess = 1.0;
        $this->stability = 0.8;
        $this->tradePartners = [];
        $this->alliances = [];
        $this->enemies = [];
        $this->attributes = [
            'type' => $type,
            'aggression' => 0.3,
            'diplomacy' => 0.7,
            'innovation_rate' => 0.02,
            'growth_rate' => 0.02,
        ];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(
        string $name,
        float $gdp = 100.0,
        float $techLevel = 1.0,
        string $type = self::CIV_TYPE_MANUFACTURING
    ): self {
        return new self($name, $gdp, $techLevel, $type);
    }

    public function addTradePartner(CivilizationNode $partner): void
    {
        if (!in_array($partner->id, $this->tradePartners)) {
            $this->tradePartners[] = $partner->id;
            $this->updatedAt = Carbon::now();
        }
    }

    public function addAlly(CivilizationNode $ally): void
    {
        if (!in_array($ally->id, $this->alliances)) {
            $this->alliances[] = $ally->id;
            $this->updatedAt = Carbon::now();
        }
    }

    public function addEnemy(CivilizationNode $enemy): void
    {
        if (!in_array($enemy->id, $this->enemies)) {
            $this->enemies[] = $enemy->id;
            $this->updatedAt = Carbon::now();
        }
    }

    public function calculatePower(): float
    {
        return ($this->gdp * 0.4) + 
               ($this->techLevel * 0.3) + 
               ($this->militaryPower * 0.2) + 
               ($this->stability * 0.1);
    }

    public function grow(float $growthMultiplier = 1.0): void
    {
        $growth = $this->attributes['growth_rate'] * $growthMultiplier;
        $this->gdp *= (1 + $growth);
        $this->techLevel *= (1 + $this->attributes['innovation_rate']);
        $this->updatedAt = Carbon::now();
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'gdp' => $this->gdp,
            'tech_level' => $this->techLevel,
            'military_power' => $this->militaryPower,
            'resource_access' => $this->resourceAccess,
            'stability' => $this->stability,
            'power' => $this->calculatePower(),
            'trade_partners' => $this->tradePartners,
            'alliances' => $this->alliances,
            'enemies' => $this->enemies,
            'attributes' => $this->attributes,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Civilization Node】\n";
        $text .= "ID: {$this->id}\n";
        $text .= "Name: {$this->name}\n";
        $text .= "Type: {$this->attributes['type']}\n";
        $text .= "GDP: ¥" . number_format($this->gdp, 2) . "\n";
        $text .= "Tech Level: " . number_format($this->techLevel, 2) . "x\n";
        $text .= "Military Power: " . number_format($this->militaryPower, 2) . "\n";
        $text .= "Stability: " . ($this->stability * 100) . "%\n";
        $text .= "Power Score: " . number_format($this->calculatePower(), 2) . "\n";
        $text .= "Trade Partners: " . count($this->tradePartners) . "\n";
        $text .= "Alliances: " . count($this->alliances) . "\n";
        $text .= "Enemies: " . count($this->enemies) . "\n";

        return $text;
    }
}
