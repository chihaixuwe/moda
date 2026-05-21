<?php

namespace App\AI\Communication;

class AgentMessageBus
{
    protected array $subscribers = [];

    public function subscribe(string $agentKey, callable $listener): void
    {
        $this->subscribers[$agentKey][] = $listener;
    }

    public function send(AgentMessage $message): array
    {
        $recipient = $message->getToAgent();

        if (empty($this->subscribers[$recipient])) {
            return [
                'success' => false,
                'message' => 'recipient_not_registered',
                'recipient' => $recipient,
            ];
        }

        $results = [];
        foreach ($this->subscribers[$recipient] as $listener) {
            $results[] = $listener($message);
        }

        return [
            'success' => true,
            'message_id' => $message->getMessageId(),
            'recipient' => $recipient,
            'results' => $results,
        ];
    }

    public function broadcast(AgentMessage $message): array
    {
        $results = [];

        foreach ($this->subscribers as $recipient => $listeners) {
            foreach ($listeners as $listener) {
                $results[$recipient][] = $listener($message);
            }
        }

        return [
            'success' => true,
            'message_id' => $message->getMessageId(),
            'broadcast_to' => array_keys($this->subscribers),
            'results' => $results,
        ];
    }
}
