<?php

namespace App\Runtime;

class AgentRuntime
{
    protected EventBus $events;

    public function __construct(EventBus $events)
    {
        $this->events = $events;
    }

    public function run(string $name, string $goal): array
    {
        $this->events->dispatch('AgentStarted', ['agent' => $name, 'goal' => $goal]);
        $this->events->dispatch('AgentThinking', ['agent' => $name, 'goal' => $goal]);

        $reply = [
            'agent' => $name,
            'goal' => $goal,
            'result' => 'AI agent completed reasoning for: ' . $goal,
        ];

        $this->events->dispatch('AgentCompleted', ['agent' => $name, 'result' => $reply]);

        return $reply;
    }
}
