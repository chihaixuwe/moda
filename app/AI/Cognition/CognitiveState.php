<?php

namespace App\AI\Cognition;

use Carbon\Carbon;

class CognitiveState
{
    protected string $stateId;
    protected string $type;
    protected array $values;
    protected array $metadata;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(string $type, array $values = [], array $metadata = [])
    {
        $this->stateId = uniqid('cognitive_state_', true);
        $this->type = $type;
        $this->values = $values;
        $this->metadata = $metadata;
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public function setValue(string $key, $value): void
    {
        $this->values[$key] = $value;
        $this->updatedAt = Carbon::now();
    }

    public function getValue(string $key, $default = null)
    {
        return $this->values[$key] ?? $default;
    }

    public function setMetadata(array $metadata): void
    {
        $this->metadata = array_merge($this->metadata, $metadata);
        $this->updatedAt = Carbon::now();
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function toArray(): array
    {
        return [
            'state_id' => $this->stateId,
            'type' => $this->type,
            'values' => $this->values,
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }
}
