<?php

namespace App\AI\Snapshots;

use Carbon\Carbon;

class CognitiveSnapshot
{
    protected string $snapshotId;
    protected string $type;
    protected array $payload;
    protected Carbon $createdAt;

    public function __construct(string $type, array $payload = [], ?string $snapshotId = null)
    {
        $this->snapshotId = $snapshotId ?? uniqid('cognitive_snapshot_', true);
        $this->type = $type;
        $this->payload = $payload;
        $this->createdAt = Carbon::now();
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function toArray(): array
    {
        return [
            'snapshot_id' => $this->snapshotId,
            'type' => $this->type,
            'payload' => $this->payload,
            'created_at' => $this->createdAt->toDateTimeString(),
        ];
    }

    public static function fromArray(array $data): self
    {
        $snapshot = new self(
            $data['type'] ?? 'cognitive_snapshot',
            $data['payload'] ?? [],
            $data['snapshot_id'] ?? null
        );

        if (isset($data['created_at'])) {
            $snapshot->createdAt = Carbon::parse($data['created_at']);
        }

        return $snapshot;
    }
}
