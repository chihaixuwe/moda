<?php

namespace App\AI\Goals;

class GoalPriorityEngine
{
    public function rankGoals(array $goals, array $context = []): array
    {
        usort($goals, function ($a, $b) use ($context) {
            $scoreA = $this->scoreGoal($a instanceof Goal ? $a : $this->wrapGoal($a), $context);
            $scoreB = $this->scoreGoal($b instanceof Goal ? $b : $this->wrapGoal($b), $context);
            return $scoreB <=> $scoreA;
        });

        return $goals;
    }

    public function scoreGoal(Goal $goal, array $context = []): float
    {
        $score = $goal->getTargetValue() * 50;
        $priority = $context['priority_boost'][$goal->getName()] ?? 0;
        $score += $priority * 10;

        if (!empty($context['trend_signal']['momentum']) && str_contains(strtolower($goal->getName()), 'trend')) {
            $score += $context['trend_signal']['momentum'] * 20;
        }

        if (!empty($goal->getConstraints()['deadline'])) {
            $score += 15;
        }

        return $score;
    }

    protected function wrapGoal(array $goalData): Goal
    {
        return Goal::make(
            $goalData['goal'] ?? ($goalData['name'] ?? 'anonymous_goal'),
            $goalData['description'] ?? '',
            $goalData['target_value'] ?? 1.0,
            $goalData['constraints'] ?? []
        );
    }
}
