<?php

namespace App\AI\Telemetry;

class AgentExecutionTrace
{
    protected string $agentName;
    protected string $task;
    protected float $durationMs;
    protected float $confidence;
    protected array $input;
    protected array $output;
    protected string $status;

    public function __construct(string $agentName, string $task, float $durationMs, float $confidence, array $input, array $output, string $status = 'success')
    {
        $this->agentName = $agentName;
        $this->task = $task;
        $this->durationMs = $durationMs;
        $this->confidence = $confidence;
        $this->input = $input;
        $this->output = $output;
        $this->status = $status;
    }

    public function toArray(): array
    {
        return [
            'agent_name' => $this->agentName,
            'task' => $this->task,
            'duration_ms' => round($this->durationMs, 2),
            'confidence' => round($this->confidence, 2),
            'status' => $this->status,
            'input' => $this->input,
            'output' => $this->output,
        ];
    }
}
