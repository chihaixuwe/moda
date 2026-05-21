<?php

namespace App\AI\Snapshots;

class UserTasteSnapshot extends CognitiveSnapshot
{
    public function __construct(array $tasteState = [], ?string $snapshotId = null)
    {
        parent::__construct('user_taste_snapshot', [
            'taste_state' => $tasteState,
        ], $snapshotId);
    }
}
