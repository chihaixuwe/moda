<?php

namespace App\AI\Agents\Collaboration;

use App\AI\Agents\Core\AgentRegistry;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CollaborationEngine
{
    protected ?int $tenantId;
    protected ?AgentRegistry $agentRegistry;
    protected Collection $conversations;
    protected array $activeSessions;

    public function __construct(?int $tenantId = null, ?AgentRegistry $agentRegistry = null)
    {
        $this->tenantId = $tenantId;
        $this->agentRegistry = $agentRegistry;
        $this->conversations = new Collection();
        $this->activeSessions = [];
    }

    public static function make(?int $tenantId = null, ?AgentRegistry $agentRegistry = null): self
    {
        return new self($tenantId, $agentRegistry);
    }

    public function setAgentRegistry(AgentRegistry $agentRegistry): self
    {
        $this->agentRegistry = $agentRegistry;
        return $this;
    }

    public function createConversation(
        string $topic,
        array $participants = [],
        string $priority = AgentConversation::PRIORITY_MEDIUM,
        array $context = []
    ): AgentConversation {
        $conversation = AgentConversation::make($topic, $participants, $priority, $context);
        $this->conversations->put($conversation->getConversationId(), $conversation);
        return $conversation;
    }

    public function getConversation(string $conversationId): ?AgentConversation
    {
        return $this->conversations->get($conversationId);
    }

    public function hasConversation(string $conversationId): bool
    {
        return $this->conversations->has($conversationId);
    }

    public function getActiveConversations(): Collection
    {
        return $this->conversations->filter(fn($c) => $c->isActive())->values();
    }

    public function getResolvedConversations(): Collection
    {
        return $this->conversations->filter(fn($c) => $c->isResolved())->values();
    }

    public function getConversationsByParticipant(string $agentName): Collection
    {
        return $this->conversations->filter(fn($c) => $c->hasParticipant($agentName))->values();
    }

    public function getConversationsByPriority(string $priority): Collection
    {
        return $this->conversations->filter(fn($c) => $c->getPriority() === $priority)->values();
    }

    public function getUrgentConversations(): Collection
    {
        return $this->getConversationsByPriority(AgentConversation::PRIORITY_URGENT);
    }

    public function getHighPriorityConversations(): Collection
    {
        return $this->getConversationsByPriority(AgentConversation::PRIORITY_HIGH);
    }

    public function startCollaboration(
        string $topic,
        array $initiatorAgent,
        array $targetAgents,
        string $priority = AgentConversation::PRIORITY_MEDIUM,
        array $context = []
    ): AgentConversation {
        $participants = array_merge([$initiatorAgent], $targetAgents);
        $conversation = $this->createConversation($topic, $participants, $priority, $context);

        $this->activeSessions[$conversation->getConversationId()] = [
            'topic' => $topic,
            'initiator' => $initiatorAgent,
            'targets' => $targetAgents,
            'started_at' => Carbon::now()->toDateTimeString(),
        ];

        return $conversation;
    }

    public function sendMessage(
        string $conversationId,
        string $from,
        string $to,
        string $content,
        array $payload = []
    ): ?array {
        $conversation = $this->getConversation($conversationId);
        if (!$conversation) {
            return null;
        }

        return $conversation->message($from, $to, $content, $payload);
    }

    public function broadcastMessage(
        string $conversationId,
        string $from,
        string $content,
        array $payload = []
    ): ?array {
        $conversation = $this->getConversation($conversationId);
        if (!$conversation) {
            return null;
        }

        return $conversation->broadcast($from, $content, $payload);
    }

    public function replyMessage(
        string $conversationId,
        string $from,
        string $to,
        string $content,
        array $payload = [],
        ?string $replyToMessageId = null
    ): ?array {
        $conversation = $this->getConversation($conversationId);
        if (!$conversation) {
            return null;
        }

        return $conversation->reply($from, $to, $content, $payload, $replyToMessageId);
    }

    public function resolveConversation(string $conversationId, string $resolution): bool
    {
        $conversation = $this->getConversation($conversationId);
        if (!$conversation) {
            return false;
        }

        $conversation->resolve($resolution);
        unset($this->activeSessions[$conversationId]);
        return true;
    }

    public function archiveConversation(string $conversationId): bool
    {
        return $this->conversations->forget($conversationId);
    }

    public function getActiveSessions(): array
    {
        return $this->activeSessions;
    }

    public function getStats(): array
    {
        return [
            'total_conversations' => $this->conversations->count(),
            'active_conversations' => $this->getActiveConversations()->count(),
            'resolved_conversations' => $this->getResolvedConversations()->count(),
            'urgent_conversations' => $this->getUrgentConversations()->count(),
            'high_priority_conversations' => $this->getHighPriorityConversations()->count(),
            'active_sessions' => count($this->activeSessions),
        ];
    }

    public function getAllConversations(): Collection
    {
        return $this->conversations;
    }

    public function clear(): self
    {
        $this->conversations = new Collection();
        $this->activeSessions = [];
        return $this;
    }

    public function toArray(): array
    {
        return [
            'tenant_id' => $this->tenantId,
            'stats' => $this->getStats(),
            'active_sessions' => $this->activeSessions,
            'conversations' => $this->conversations->map(fn($c) => $c->toArray())->toArray(),
        ];
    }

    public function toText(): string
    {
        $stats = $this->getStats();

        $text = "【Agent 协作引擎】\n\n";
        $text .= "统计信息：\n";
        $text .= "  总对话数：{$stats['total_conversations']}\n";
        $text .= "  活跃对话：{$stats['active_conversations']}\n";
        $text .= "  已解决对话：{$stats['resolved_conversations']}\n";
        $text .= "  紧急对话：{$stats['urgent_conversations']}\n";
        $text .= "  高优先级对话：{$stats['high_priority_conversations']}\n";
        $text .= "  活跃会话：{$stats['active_sessions']}\n";

        $activeConversations = $this->getActiveConversations();
        if ($activeConversations->count() > 0) {
            $text .= "\n---\n";
            $text .= "活跃对话：\n";
            foreach ($activeConversations as $conv) {
                $text .= "\n" . $conv->toText();
            }
        }

        return $text;
    }
}
