<?php

namespace App\AI\Agents\Core;

use App\AI\Agents\Contracts\AgentInterface;
use App\AI\EventBus\AIEventBus;
use Illuminate\Support\Collection;

class AgentRegistry
{
    protected ?int $tenantId;
    protected Collection $agents;
    protected ?AIEventBus $eventBus;

    public function __construct(?int $tenantId = null, ?AIEventBus $eventBus = null)
    {
        $this->tenantId = $tenantId;
        $this->agents = new Collection();
        $this->eventBus = $eventBus;
    }

    public static function make(?int $tenantId = null, ?AIEventBus $eventBus = null): self
    {
        return new self($tenantId, $eventBus);
    }

    public function register(AgentInterface $agent): self
    {
        $agentName = $agent->getName();

        if ($agent instanceof BaseAgent) {
            $agent->setTenantId($this->tenantId);
            $agent->setAgentRegistry($this);
        }

        $this->agents->put($agentName, $agent);

        return $this;
    }

    public function unregister(string $agentName): self
    {
        $this->agents->forget($agentName);
        return $this;
    }

    public function getAgent(string $agentName): ?AgentInterface
    {
        return $this->agents->get($agentName);
    }

    public function hasAgent(string $agentName): bool
    {
        return $this->agents->has($agentName);
    }

    public function getAllAgents(): Collection
    {
        return $this->agents;
    }

    public function getAgentsByCapability(string $capability): Collection
    {
        return $this->agents->filter(function (AgentInterface $agent) use ($capability) {
            return $agent->canHandle($capability);
        });
    }

    public function getAgentsByStatus(string $status): Collection
    {
        return $this->agents->filter(function (AgentInterface $agent) use ($status) {
            return method_exists($agent, 'getStatus') && $agent->getStatus() === $status;
        });
    }

    public function getIdleAgents(): Collection
    {
        return $this->getAgentsByStatus(BaseAgent::STATUS_IDLE);
    }

    public function getBusyAgents(): Collection
    {
        return $this->getAgentsByStatus(BaseAgent::STATUS_BUSY);
    }

    public function setEventBus(AIEventBus $eventBus): self
    {
        $this->eventBus = $eventBus;

        foreach ($this->agents as $agent) {
            if ($agent instanceof BaseAgent) {
                $agent->setAgentRegistry($this);
            }
        }

        return $this;
    }

    public function getEventBus(): ?AIEventBus
    {
        return $this->eventBus;
    }

    public function dispatchTask(string $agentName, string $taskType, array $payload = []): ?AgentResponse
    {
        $agent = $this->getAgent($agentName);

        if (!$agent) {
            return null;
        }

        $task = AgentTask::make($taskType, $agentName, $payload);

        return $agent->executeTask($task);
    }

    public function broadcastTask(string $taskType, array $payload = []): array
    {
        $results = [];

        foreach ($this->agents as $agentName => $agent) {
            if ($agent->canHandle($taskType)) {
                try {
                    $task = AgentTask::make($taskType, $agentName, $payload);
                    $results[$agentName] = $agent->executeTask($task);
                } catch (\Exception $e) {
                    $results[$agentName] = [
                        'error' => $e->getMessage(),
                    ];
                }
            }
        }

        return $results;
    }

    public function sendMessage(string $fromAgent, string $toAgent, string $taskType, array $payload = []): ?AgentMessage
    {
        $agent = $this->getAgent($fromAgent);

        if (!$agent || !($agent instanceof \App\AI\Agents\Contracts\CollaborativeAgentInterface)) {
            return null;
        }

        return $agent->sendMessage($toAgent, $taskType, $payload);
    }

    public function getStatusSummary(): array
    {
        $total = $this->agents->count();
        $idle = $this->getIdleAgents()->count();
        $busy = $this->getBusyAgents()->count();

        return [
            'total_agents' => $total,
            'idle_agents' => $idle,
            'busy_agents' => $busy,
            'agents' => $this->agents->map(function (AgentInterface $agent) {
                return $agent->toArray();
            })->toArray(),
        ];
    }

    public function toArray(): array
    {
        return [
            'tenant_id' => $this->tenantId,
            'agent_count' => $this->agents->count(),
            'agent_names' => $this->agents->keys()->toArray(),
            'status_summary' => $this->getStatusSummary(),
        ];
    }

    public function clear(): self
    {
        $this->agents = new Collection();
        return $this;
    }
}
