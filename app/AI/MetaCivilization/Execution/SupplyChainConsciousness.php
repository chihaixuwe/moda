<?php

namespace App\AI\MetaCivilization\Execution;

use Illuminate\Support\Facades\Log;

class SupplyChainConsciousness
{
    protected string $systemId;
    protected array $observations;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->systemId = uniqid('supply_chain_consciousness_', true);
        $this->config = array_merge([
            'visibility' => 'global',
        ], $config);
        $this->observations = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function observe(array $event): void
    {
        $this->observations[] = array_merge($event, ['observed_at' => now()->toDateTimeString()]);
        Log::info('[SupplyChainConsciousness] Event observed', $event);
    }

    public function getObservations(): array
    {
        return $this->observations;
    }
}
