<?php

namespace App\AI\Meta;

use Illuminate\Support\Facades\Log;

class SelfReflectionEngine
{
    protected array $reflections = [];

    public function reflect(array $outcomes): void
    {
        foreach ($outcomes as $outcome) {
            $this->reflections[] = [
                'outcome' => $outcome,
                'reflected_at' => now()->toDateTimeString(),
            ];
        }

        Log::debug('[SelfReflectionEngine] Reflection recorded', [
            'outcome_count' => count($outcomes),
        ]);
    }

    public function summarize(): array
    {
        $errors = array_filter($this->reflections, fn($reflection) => !empty($reflection['outcome']['error']));
        $successes = array_filter($this->reflections, fn($reflection) => empty($reflection['outcome']['error']));

        return [
            'total_reflections' => count($this->reflections),
            'error_count' => count($errors),
            'success_count' => count($successes),
            'last_reflection' => end($this->reflections)['reflected_at'] ?? null,
        ];
    }

    public function identifyWeaknesses(): array
    {
        $weaknesses = [];

        foreach ($this->reflections as $reflection) {
            if (!empty($reflection['outcome']['error'])) {
                $weaknesses[] = $reflection['outcome'];
            }
        }

        return [
            'weakness_count' => count($weaknesses),
            'weaknesses' => $weaknesses,
            'timestamp' => now()->toDateTimeString(),
        ];
    }
}
