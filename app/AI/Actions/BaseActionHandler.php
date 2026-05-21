<?php

namespace App\AI\Actions;

use Illuminate\Support\Facades\Log;
use Throwable;

abstract class BaseActionHandler
{
    protected string $type;
    protected string $name;
    protected array $metadata;

    public function __construct(string $type, string $name = '')
    {
        $this->type = $type;
        $this->name = $name ?: $type;
        $this->metadata = [];
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function addMetadata(string $key, $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    abstract public function handle(ActionIntent $intent): array;

    public function dryRun(ActionIntent $intent): array
    {
        Log::info("[BaseActionHandler] Dry run for {$this->type}", [
            'intent_id' => $intent->getIntentId(),
            'payload' => $intent->getPayload(),
        ]);

        return [
            'handler' => $this->name,
            'type' => $this->type,
            'dry_run' => true,
            'intent_payload' => $intent->getPayload(),
            'timestamp' => now()->toDateTimeString(),
        ];
    }

    public function rollback(ActionIntent $intent): void
    {
        Log::info("[BaseActionHandler] Rollback for {$this->type}", [
            'intent_id' => $intent->getIntentId(),
        ]);
    }

    protected function log(string $level, string $message, array $context = []): void
    {
        Log::log($level, "[{$this->name}] {$message}", $context);
    }
}
