<?php

namespace App\AI\MetaCivilization\Coordination;

use Illuminate\Support\Facades\Log;

class InterRegionConsensusEngine
{
    protected string $engineId;
    protected array $votes;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('interregion_consensus_', true);
        $this->votes = [];
        $this->config = array_merge([
            'consensus_threshold' => 0.66,
        ], $config);
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function submitVote(string $regionId, array $vote): void
    {
        $this->votes[$regionId] = array_merge(['region_id' => $regionId, 'voted_at' => now()->toDateTimeString()], $vote);
        Log::info('[InterRegionConsensusEngine] Vote submitted', ['region_id' => $regionId]);
    }

    public function evaluateConsensus(): array
    {
        $consensus = count($this->votes) > 0 ? (array_sum(array_column($this->votes, 'weight')) / count($this->votes)) : 0;

        return [
            'engine_id' => $this->engineId,
            'consensus' => $consensus,
            'status' => $consensus >= $this->config['consensus_threshold'] ? 'reached' : 'pending',
        ];
    }
}
