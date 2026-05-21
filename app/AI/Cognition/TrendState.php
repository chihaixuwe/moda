<?php

namespace App\AI\Cognition;

class TrendState extends CognitiveState
{
    public function __construct(array $trendProfile = [], array $metadata = [])
    {
        parent::__construct('trend_state', $trendProfile, $metadata);
    }

    public function recordTrendSignal(string $trendName, float $velocity, float $momentum, array $attributes = []): void
    {
        $signals = $this->getValue('signals', []);
        $signals[] = [
            'trend_name' => $trendName,
            'velocity' => $velocity,
            'momentum' => $momentum,
            'attributes' => $attributes,
            'recorded_at' => now()->toDateTimeString(),
        ];

        $this->setValue('signals', $signals);
        $this->setValue('last_signal', end($signals));
    }

    public function getTrajectory(): array
    {
        return $this->getValue('trajectory', []);
    }

    public function setTrajectory(array $trajectory): void
    {
        $this->setValue('trajectory', $trajectory);
    }

    public function summarizeTrend(): array
    {
        return [
            'latest' => $this->getValue('last_signal', []),
            'trajectory' => $this->getTrajectory(),
            'trend_profile' => $this->getValue('trend_profile', []),
        ];
    }
}
