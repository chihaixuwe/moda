<?php

namespace App\AI\Governance;

use Illuminate\Support\Facades\Log;

class EthicsRuntime
{
    protected array $rules = [];

    public function __construct(array $rules = [])
    {
        $this->rules = $rules;
    }

    public static function make(array $rules = []): self
    {
        return new self($rules);
    }

    public function evaluateDecision(array $decision): array
    {
        $violations = [];

        foreach ($this->rules as $rule) {
            if (!$rule($decision)) {
                $violations[] = 'rule_violation';
            }
        }

        $result = [
            'compliant' => empty($violations),
            'violations' => $violations,
            'checked_at' => now()->toDateTimeString(),
        ];

        Log::debug('[EthicsRuntime] Decision ethics evaluated', [
            'decision_type' => $decision['type'] ?? 'unknown',
            'compliant' => $result['compliant'],
        ]);

        return $result;
    }
}
