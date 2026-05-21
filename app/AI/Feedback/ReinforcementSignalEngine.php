<?php

namespace App\AI\Feedback;

class ReinforcementSignalEngine
{
    public function createSignal(string $userId, array $feedback, float $score): array
    {
        return [
            'signal_id' => uniqid('reinforcement_signal_', true),
            'user_id' => $userId,
            'score' => $score,
            'feedback' => $feedback,
            'signal_strength' => $this->calculateStrength($score, $feedback),
            'generated_at' => now()->toDateTimeString(),
        ];
    }

    protected function calculateStrength(float $score, array $feedback): float
    {
        $strength = $score;

        if (!empty($feedback['engagement'])) {
            $strength += min(max((float)$feedback['engagement'] / 20, 0.0), 1.0);
        }

        if (!empty($feedback['purchase_intent'])) {
            $strength += min(max((float)$feedback['purchase_intent'] / 20, 0.0), 1.0);
        }

        return round(max($strength, -3.0), 3);
    }
}
