<?php

namespace App\AI\MetaCivilization\Safety;

use Illuminate\Support\Facades\Log;

class RecursiveBoundarySystem
{
    protected string $systemId;
    protected array $rules;
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->systemId = uniqid('recursive_boundary_', true);
        $this->config = array_merge([
            'max_recursion_depth' => 7,
        ], $config);
        $this->rules = [];
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function defineRule(string $ruleId, array $rule): void
    {
        $this->rules[$ruleId] = array_merge(['rule_id' => $ruleId], $rule);
        Log::info('[RecursiveBoundarySystem] Rule defined', ['rule_id' => $ruleId]);
    }

    public function evaluateBoundaries(array $context): array
    {
        return [
            'system_id' => $this->systemId,
            'rules' => array_values($this->rules),
            'context' => $context,
            'safe' => count($this->rules) > 0,
        ];
    }
}
