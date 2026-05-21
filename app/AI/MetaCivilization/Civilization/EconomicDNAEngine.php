<?php

namespace App\AI\MetaCivilization\Civilization;

use Illuminate\Support\Facades\Log;

class EconomicDNAEngine
{
    protected string $engineId;
    protected array $dnaLibrary;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('economic_dna_', true);
        $this->config = array_merge([
            'innovation_rate' => 0.3,
        ], $config);
        $this->dnaLibrary = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function encodeEconomy(array $economy): array
    {
        $dnaId = uniqid('economic_dna_', true);
        $dna = [
            'dna_id' => $dnaId,
            'signature' => md5(json_encode($economy)),
            'economy' => $economy,
            'created_at' => now()->toDateTimeString(),
        ];
        $this->dnaLibrary[$dnaId] = $dna;
        Log::info('[EconomicDNAEngine] Economy encoded to DNA', ['dna_id' => $dnaId]);

        return $dna;
    }

    public function decodeDNA(string $dnaId): ?array
    {
        return $this->dnaLibrary[$dnaId] ?? null;
    }
}
