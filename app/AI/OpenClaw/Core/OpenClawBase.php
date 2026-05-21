<?php

namespace App\AI\OpenClaw\Core;

use App\AI\OpenClaw\Contracts\CollaborativeAgentInterface;

abstract class OpenClawBase implements CollaborativeAgentInterface
{
    protected string $name;
    protected array $subscribedEvents = [];

    public function __construct(string $name)
    {
        $this->name = $name;
        OpenClawRegistry::getInstance()->register($name, $this);
    }

    public function subscribeEvent(string $event, callable $callback): void
    {
        $this->subscribedEvents[$event] = $callback;
    }

    public function notifyAgent(string $agentName, array $data): void
    {
        $agent = OpenClawRegistry::getInstance()->get($agentName);
        if ($agent) {
            $agent->receiveMessage(['from' => $this->name, 'payload' => $data]);
        }
    }

    public function receiveMessage(array $data): void
    {
        $event = $data['event'] ?? null;
        $payload = $data['payload'] ?? $data['payload'] ?? $data;
        if ($event && isset($this->subscribedEvents[$event])) {
            ($this->subscribedEvents[$event])($payload);
        }
    }

    abstract public function runTask(array $params): array;
}
