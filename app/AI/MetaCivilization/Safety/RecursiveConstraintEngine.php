<?php

namespace App\AI\MetaCivilization\Safety;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RecursiveConstraintEngine
{
    protected string $engineId;
    protected array $constraints;
    protected array $constraintHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->engineId = uniqid('recursive_constraint_', true);
        $this->constraints = array_merge([
            'max_recursion_depth' => 5,
            'max_agent_generation' => 100,
            'resource_usage_limit' => 0.8,
        ], $config['constraints'] ?? []);
        $this->constraintHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function validate(array $payload): array
    {
        $issues = [];

        if (($payload['recursion_depth'] ?? 0) > ($this->constraints['max_recursion_depth'] ?? 5)) {
            $issues[] = 'recursion_depth_exceeded';
        }

        if (($payload['generated_agents'] ?? 0) > ($this->constraints['max_agent_generation'] ?? 100)) {
            $issues[] = 'agent_generation_cap_reached';
        }

        if (($payload['resource_usage'] ?? 0) > ($this->constraints['resource_usage_limit'] ?? 0.8)) {
            $issues[] = 'resource_usage_exceeded';
        }

        $result = [
            'payload' => $payload,
            'valid' => empty($issues),
            'issues' => $issues,
            'checked_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->constraintHistory[] = $result;
        $this->updatedAt = Carbon::now();

        Log::info('[RecursiveConstraintEngine] Constraint validation', $result);

        return $result;
    }

    public function getConstraintHistory(): array
    {
        return $this->constraintHistory;
    }

    public function toArray(): array
    {
        return [
            'engine_id' => $this->engineId,
            'constraints' => $this->constraints,
            'history_count' => count($this->constraintHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Recursive Constraint Engine】\n";
        $text .= "Engine ID: {$this->engineId}\n";
        $text .= "Constraint Checks: " . count($this->constraintHistory) . "\n";
        $text .= "🛡️ Purpose: 递归约束引擎 - 防止无限递归与资源失控\n";

        return $text;
    }
}
