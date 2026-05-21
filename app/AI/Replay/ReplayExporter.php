<?php
namespace App\AI\Replay;

class ReplayExporter
{
    protected ReplayEngine $engine;

    public function __construct(ReplayEngine $engine)
    {
        $this->engine = $engine;
    }

    public function exportWorkflow(string $workflowId, string $startId = '-', int $count = 1000)
    {
        $frames = $this->engine->getFramesForWorkflow($workflowId, $startId, $count);
        return json_encode(['workflowId' => $workflowId, 'frames' => $frames], JSON_UNESCAPED_UNICODE);
    }
}
