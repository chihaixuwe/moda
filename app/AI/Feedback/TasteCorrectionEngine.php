<?php

namespace App\AI\Feedback;

use App\AI\Cognition\UserTasteState;

class TasteCorrectionEngine
{
    public function correctTaste(UserTasteState $tasteState, array $corrections): UserTasteState
    {
        foreach ($corrections as $key => $value) {
            if (is_array($value)) {
                $existing = (array) $tasteState->getValue($key, []);
                $tasteState->setValue($key, array_values(array_unique(array_merge($existing, $value))));
                continue;
            }

            $tasteState->setValue($key, $value);
        }

        return $tasteState;
    }
}
