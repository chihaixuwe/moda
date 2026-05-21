<?php

namespace App\AI\Hooks;

use App\AI\Events\ConversationEvent;
use App\AI\Runtime\AIEventBus;

class ConversationHook extends BaseHook
{
    public function recordUserMessage(string $userId, string $tenantId, string $conversationId, string $message, array $context = []): void
    {
        $event = ConversationEvent::userMessage($userId, $tenantId, $conversationId, $message, $context, $context);
        $this->publish('fashion.conversation', ['event' => $event, 'source' => 'conversation']);
    }

    public function recordAssistantMessage(string $userId, string $tenantId, string $conversationId, string $message, array $recommendations = [], array $actions = [], array $context = []): void
    {
        $event = ConversationEvent::assistantMessage($userId, $tenantId, $conversationId, $message, $recommendations, $actions, $context);
        $this->publish('fashion.conversation', ['event' => $event, 'source' => 'conversation']);
    }
}
