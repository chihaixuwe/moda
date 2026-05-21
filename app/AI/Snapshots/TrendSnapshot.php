<?php

namespace App\AI\Snapshots;

class TrendSnapshot extends CognitiveSnapshot
{
    public function __construct(array $trendState = [], ?string $snapshotId = null)
    {
        parent::__construct('trend_snapshot', [
            'trend_state' => $trendState,
        ], $snapshotId);
    }
}
