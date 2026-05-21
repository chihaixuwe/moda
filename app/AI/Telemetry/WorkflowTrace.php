<?php

namespace App\AI\Telemetry;

class WorkflowTrace
{
    protected string $workflowId;
    protected array $traces = [];

    public function __construct(string $workflowId)
    {
        $this->workflowId = $workflowId;
    }

    public function addTrace(string $name, array $details): void
    {
        $this->traces[] = array_merge([
            'name' => $name,
            'timestamp' => now()->toDateTimeString(),
        ], $details);
    }

    public function toArray(): array
    {
        return [
            'workflow_id' => $this->workflowId,
            'trace_entries' => $this->traces,
            'entry_count' => count($this->traces),
            'recorded_at' => now()->toDateTimeString(),
        ];
    }
}
