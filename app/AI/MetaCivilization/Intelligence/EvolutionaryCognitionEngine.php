<?php

namespace App\AI\MetaCivilization\Intelligence;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class EvolutionaryCognitionEngine
{
    protected string $engineId;
    protected array $config;
    protected array $cognitionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('evolutionary_cognition_', true);
        $this->config = array_merge([
            'specialization_depth' => 3,
            'creativity_boost' => 0.2,
            'diversity_bias' => 0.3,
        ], $config);
        $this->cognitionHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function generateSpecialization(AgentGenome $genome): AgentGenome
    {
        $specialization = $genome->getSpecialization();
        $specialization['domain'] = $specialization['domain'] === 'general' ? 'economic' : $specialization['domain'];
        $specialization['role'] = $specialization['role'] === 'agent' ? 'specialist' : $specialization['role'];

        $genome->mutate([
            'adaptability' => min(1.0, $genome->getTraits()['adaptability'] + 0.1),
            'efficiency' => min(1.0, $genome->getTraits()['efficiency'] + 0.05),
        ]);

        $this->cognitionHistory[] = [
            'genome_id' => $genome->toArray()['genome_id'],
            'specialization' => $specialization,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
        $this->updatedAt = Carbon::now();

        return new AgentGenome([
            'traits' => $genome->getTraits(),
            'specialization' => $specialization,
            'fitness' => $genome->getFitness(),
        ]);
    }

    public function assessCognition(array $genomeProfiles): array
    {
        $assessment = [];
        foreach ($genomeProfiles as $profile) {
            $assessment[] = [
                'genome_id' => $profile['genome_id'] ?? uniqid('agent_genome_', true),
                'cognitive_score' => min(1.0, ($profile['traits']['efficiency'] ?? 0) * 0.4 + ($profile['traits']['adaptability'] ?? 0) * 0.4 + ($profile['traits']['stability'] ?? 0) * 0.2),
            ];
        }

        return $assessment;
    }

    public function getCognitionHistory(): array
    {
        return $this->cognitionHistory;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'config' => $this->config,
            'history_count' => count($this->cognitionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Evolutionary Cognition Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Specialization Depth: {$this->config['specialization_depth']}\n";
        $text .= "Cognition Records: " . count($this->cognitionHistory) . "\n";
        $text .= "🧠 Purpose: 递归认知引擎 - 生成专业化 Agent 并形成产业生态\n";

        return $text;
    }
}
