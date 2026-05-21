<?php

namespace App\AI\Evolution;

class StyleMutationEngine
{
    public function mutateStyleProfile(array $styleProfile, array $mutationParameters = []): array
    {
        $mutated = $styleProfile;

        if (isset($mutationParameters['add_style'])) {
            $mutated['secondary_styles'] = array_unique(array_merge($mutated['secondary_styles'] ?? [], [$mutationParameters['add_style']]));
        }

        if (isset($mutationParameters['tune_colors'])) {
            $mutated['color_preferences'] = array_unique(array_merge($mutated['color_preferences'] ?? [], $mutationParameters['tune_colors']));
        }

        if (isset($mutationParameters['shift_silhouettes'])) {
            $mutated['silhouette_preferences'] = array_unique(array_merge($mutated['silhouette_preferences'] ?? [], $mutationParameters['shift_silhouettes']));
        }

        return array_merge($mutated, [
            'mutated_at' => now()->toDateTimeString(),
            'mutation_parameters' => $mutationParameters,
        ]);
    }
}
