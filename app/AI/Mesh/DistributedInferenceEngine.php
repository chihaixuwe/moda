<?php

namespace App\AI\Mesh;

use App\AI\Infrastructure\InferenceRouter as CoreInferenceRouter;

class DistributedInferenceEngine
{
    protected AgentMesh $agentMesh;
    protected CoreInferenceRouter $coreRouter;
    protected MeshRouter $meshRouter;

    public function __construct(AgentMesh $agentMesh, CoreInferenceRouter $coreRouter, MeshRouter $meshRouter)
    {
        $this->agentMesh = $agentMesh;
        $this->coreRouter = $coreRouter;
        $this->meshRouter = $meshRouter;
    }

    public function distributeInference(string $taskType, array $context = [], ?string $preferredProvider = null): array
    {
        $routing = $this->coreRouter->route($taskType, $context, $preferredProvider);
        $message = MeshMessage::make('distributed_inference', '*', $taskType, [
            'context' => $context,
            'routing' => $routing,
        ]);

        $result = $this->agentMesh->routeMessage($message, [
            'task_type' => $taskType,
            'context' => $context,
            'preferred_provider' => $preferredProvider,
        ]);

        return [
            'routing' => $routing,
            'mesh_result' => $result,
        ];
    }
}
