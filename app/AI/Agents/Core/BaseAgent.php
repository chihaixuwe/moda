<?php

namespace App\AI\Agents\Core;

use App\AI\Agents\Contracts\AgentInterface;
use App\AI\Agents\Contracts\CollaborativeAgentInterface;
use App\AI\Core\DataEngine\DataEngine;
use App\AI\Memory\MemoryEngine;
use App\AI\EventBus\AIEventBus;
use Carbon\Carbon;

abstract class BaseAgent implements AgentInterface, CollaborativeAgentInterface
{
    public const STATUS_IDLE = 'idle';
    public const STATUS_BUSY = 'busy';
    public const STATUS_ERROR = 'error';

    protected string $name;
    protected string $description;
    protected array $capabilities;
    protected string $status;
    protected ?int $tenantId;
    protected ?DataEngine $dataEngine;
    protected ?MemoryEngine $memoryEngine;
    protected ?AgentRegistry $agentRegistry;
    protected array $receivedMessages = [];
    protected array $messageCallbacks = [];

    public function __construct(
        ?int $tenantId = null,
        ?DataEngine $dataEngine = null,
        ?MemoryEngine $memoryEngine = null,
        ?AgentRegistry $agentRegistry = null
    ) {
        $this->tenantId = $tenantId;
        $this->dataEngine = $dataEngine;
        $this->memoryEngine = $memoryEngine;
        $this->agentRegistry = $agentRegistry;
        $this->status = self::STATUS_IDLE;
        $this->capabilities = [];
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getCapabilities(): array
    {
        return $this->capabilities;
    }

    public function canHandle(string $taskType): bool
    {
        return in_array($taskType, $this->capabilities, true);
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isIdle(): bool
    {
        return $this->status === self::STATUS_IDLE;
    }

    public function isBusy(): bool
    {
        return $this->status === self::STATUS_BUSY;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function setTenantId(?int $tenantId): self
    {
        $this->tenantId = $tenantId;
        return $this;
    }

    public function getTenantId(): ?int
    {
        return $this->tenantId;
    }

    public function setDataEngine(DataEngine $dataEngine): self
    {
        $this->dataEngine = $dataEngine;
        return $this;
    }

    public function setMemoryEngine(MemoryEngine $memoryEngine): self
    {
        $this->memoryEngine = $memoryEngine;
        return $this;
    }

    public function setAgentRegistry(AgentRegistry $agentRegistry): self
    {
        $this->agentRegistry = $agentRegistry;
        return $this;
    }

    public function receiveMessage(AgentMessage $message): void
    {
        $message->markAsReceived();
        $this->receivedMessages[] = $message;

        foreach ($this->messageCallbacks as $callback) {
            try {
                $callback($message);
            } catch (\Exception $e) {
                // Ignore callback errors
            }
        }
    }

    public function onMessageReceived(callable $callback): void
    {
        $this->messageCallbacks[] = $callback;
    }

    public function sendMessage(string $toAgent, string $taskType, array $payload = []): AgentMessage
    {
        $message = AgentMessage::make(
            $this->name,
            $toAgent,
            $taskType,
            $payload
        );

        if ($this->agentRegistry && $toAgent !== '*') {
            $agent = $this->agentRegistry->getAgent($toAgent);
            if ($agent) {
                $agent->receiveMessage($message);
            }
        }

        return $message;
    }

    public function broadcastMessage(string $taskType, array $payload = []): array
    {
        $message = AgentMessage::broadcast(
            $this->name,
            $taskType,
            $payload
        );

        $results = [];

        if ($this->agentRegistry) {
            foreach ($this->agentRegistry->getAllAgents() as $agent) {
                if ($agent->getName() !== $this->name) {
                    try {
                        $agent->receiveMessage($message);
                        $results[$agent->getName()] = 'received';
                    } catch (\Exception $e) {
                        $results[$agent->getName()] = 'error: ' . $e->getMessage();
                    }
                }
            }
        }

        return $results;
    }

    public function requestCollaboration(string $toAgent, string $taskType, array $payload = []): array
    {
        $message = $this->sendMessage($toAgent, $taskType, $payload);

        return [
            'message_id' => $message->getId(),
            'from' => $this->name,
            'to' => $toAgent,
            'task_type' => $taskType,
            'payload' => $payload,
            'sent_at' => $message->getSentAt()->toDateTimeString(),
        ];
    }

    public function subscribeToEvents(array $eventTypes): void
    {
        if (!$this->agentRegistry || !$this->agentRegistry->getEventBus()) {
            return;
        }

        $eventBus = $this->agentRegistry->getEventBus();

        foreach ($eventTypes as $eventType) {
            $eventBus->subscribe()->on($eventType, function ($event) {
                $this->onEventReceived($event);
            }, $this->name . '_event_handler');
        }
    }

    protected function onEventReceived($event): void
    {
        // Override in subclass to handle events
    }

    public function executeTask(AgentTask $task): AgentResponse
    {
        $this->setStatus(self::STATUS_BUSY);
        $task->start();

        try {
            $startTime = microtime(true);
            $result = $this->doExecuteTask($task);
            $executionTime = round(microtime(true) - $startTime, 4);

            $task->complete();
            $this->setStatus(self::STATUS_IDLE);

            return AgentResponse::success(
                $task->getId(),
                $this->name,
                $result,
                'Task completed successfully'
            )->setExecutionTime($executionTime);
        } catch (\Exception $e) {
            $task->fail($e->getMessage());
            $this->setStatus(self::STATUS_ERROR);

            return AgentResponse::error(
                $task->getId(),
                $this->name,
                $e->getMessage(),
                [$e->getMessage()]
            );
        }
    }

    abstract protected function doExecuteTask(AgentTask $task): array;

    public function getReceivedMessages(int $limit = 50): array
    {
        return array_slice($this->receivedMessages, -$limit);
    }

    public function clearReceivedMessages(): self
    {
        $this->receivedMessages = [];
        return $this;
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'capabilities' => $this->capabilities,
            'status' => $this->status,
            'tenant_id' => $this->tenantId,
            'received_messages_count' => count($this->receivedMessages),
        ];
    }
}
