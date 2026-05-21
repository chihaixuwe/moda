<?php

namespace App\AI\MetaCivilization\Execution;

use Illuminate\Support\Facades\Log;

class PlanetaryMarketInterface
{
    protected string $interfaceId;
    protected array $markets;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->interfaceId = uniqid('planetary_market_', true);
        $this->config = array_merge([
            'market_depth' => 10,
        ], $config);
        $this->markets = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function registerMarket(string $marketId, array $metadata = []): void
    {
        $this->markets[$marketId] = array_merge(['market_id' => $marketId], $metadata);
        Log::info('[PlanetaryMarketInterface] Market registered', ['market_id' => $marketId]);
    }

    public function listMarkets(): array
    {
        return array_values($this->markets);
    }
}
