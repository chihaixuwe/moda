<?php

namespace App\AI\Feedback;

use App\AI\Feedback\BehaviorScoringEngine;
use App\AI\Feedback\ReinforcementSignalEngine;
use App\AI\Persistence\AgentMemoryRepository;
use App\AI\Persistence\RuntimePersistenceManager;
use App\AI\Snapshots\RuntimeSnapshot;

class RecommendationFeedbackEngine
{
    protected AgentMemoryRepository $agentMemoryRepository;
    protected RuntimePersistenceManager $persistenceManager;

    public function __construct(AgentMemoryRepository $agentMemoryRepository, RuntimePersistenceManager $persistenceManager)
    {
        $this->agentMemoryRepository = $agentMemoryRepository;
        $this->persistenceManager = $persistenceManager;
    }

    public function recordFeedback(string $userId, array $feedback, ?int $tenantId = null): array
    {
        $score = (new BehaviorScoringEngine())->scoreFeedback($feedback);
        $signal = (new ReinforcementSignalEngine())->createSignal($userId, $feedback, $score);

        $this->persistenceManager->persistRuntimeSnapshot(new RuntimeSnapshot([
            'user_id' => $userId,
            'feedback' => $feedback,
            'feedback_score' => $score,
            'signal' => $signal,
        ]), $tenantId);

        return [
            'score' => $score,
            'signal' => $signal,
            'feedback' => $feedback,
        ];
    }
}
