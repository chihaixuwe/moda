<?php

namespace App\AI\Cognition;

class UserTasteState extends CognitiveState
{
    public function __construct(array $tasteProfile = [], array $metadata = [])
    {
        parent::__construct('user_taste', $tasteProfile, $metadata);
    }

    public function recordTasteShift(array $fromStyle, array $toStyle): void
    {
        $this->setValue('current_taste', $toStyle);
        $this->setValue('previous_taste', $fromStyle);
        $this->setValue('last_shifted_at', now()->toDateTimeString());
    }

    public function getCurrentTasteProfile(): array
    {
        return $this->getValue('current_taste', []);
    }

    public function getTasteTrajectory(): array
    {
        return $this->getValue('trajectory', []);
    }

    public function updateTrajectory(array $trajectory): void
    {
        $this->setValue('trajectory', $trajectory);
    }

    public function toArray(): array
    {
        $payload = parent::toArray();
        $payload['taste_summary'] = [
            'current' => $this->getCurrentTasteProfile(),
            'trajectory' => $this->getTasteTrajectory(),
        ];

        return $payload;
    }
}
