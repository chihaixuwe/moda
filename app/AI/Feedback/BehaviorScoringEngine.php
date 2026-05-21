<?php

namespace App\AI\Feedback;

class BehaviorScoringEngine
{
    public function scoreFeedback(array $feedback): float
    {
        $score = 0.0;

        if (isset($feedback['liked']) && $feedback['liked'] === true) {
            $score += 1.0;
        }

        if (isset($feedback['disliked']) && $feedback['disliked'] === true) {
            $score -= 1.0;
        }

        $score += min(max((float)($feedback['engagement'] ?? 0) / 10, 0.0), 2.0);
        $score += min(max((float)($feedback['purchase_intent'] ?? 0) / 10, 0.0), 3.0);

        return round($score, 2);
    }
}
