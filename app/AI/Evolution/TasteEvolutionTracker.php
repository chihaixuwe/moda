<?php

namespace App\AI\Evolution;

use App\AI\Cognition\UserTasteState;

class TasteEvolutionTracker
{
    protected UserTasteState $tasteState;

    public function __construct(UserTasteState $tasteState = null)
    {
        $this->tasteState = $tasteState ?? new UserTasteState([]);
    }

    public function recordBehavior(array $eventPayload): array
    {
        $currentTaste = $this->tasteState->getCurrentTasteProfile();
        $trajectory = $this->tasteState->getTasteTrajectory();

        $styleShift = $eventPayload['style'] ?? [];
        if (!empty($styleShift)) {
            $this->tasteState->setValue('previous_taste', $currentTaste);
            $this->tasteState->setValue('current_taste', $styleShift);
            $trajectory[] = [
                'timestamp' => now()->toDateTimeString(),
                'style' => $styleShift,
                'source' => $eventPayload['source'] ?? 'behavior',
            ];
            $this->tasteState->updateTrajectory($trajectory);
        }

        return $this->tasteState->toArray();
    }

    public function getTasteState(): UserTasteState
    {
        return $this->tasteState;
    }
}
