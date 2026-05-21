<?php

namespace App\AI\Simulation;

class UserTasteSimulator
{
    public function simulate(array $parameters = []): array
    {
        $profiles = [
            'classic',
            'street',
            'minimal',
            'avant-garde',
            'sustainable',
        ];

        $profile = $parameters['profile'] ?? $profiles[array_rand($profiles)];
        $shift = rand(1, 15) / 10;

        return [
            'scenario' => 'user_taste',
            'profile' => $profile,
            'shift_magnitude' => $shift,
            'preference_trend' => $parameters['preference_trend'] ?? 'more_sustainable',
            'engagement_probability' => rand(40, 85) / 100,
            'predicted_style_shift' => $profile === 'street' ? 'sports_luxe' : 'refined_neutral',
            'generated_at' => now()->toDateTimeString(),
        ];
    }
}
