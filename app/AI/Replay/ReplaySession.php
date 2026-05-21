<?php
namespace App\AI\Replay;

use Illuminate\Support\Str;

class ReplaySession
{
    public string $id;
    public string $workflowId;
    public string $cursor;
    public float $speed;

    public function __construct(string $workflowId, string $cursor = '0-0', float $speed = 1.0)
    {
        $this->id = Str::uuid()->toString();
        $this->workflowId = $workflowId;
        $this->cursor = $cursor;
        $this->speed = $speed;
    }

    public function toArray()
    {
        return ['id' => $this->id, 'workflowId' => $this->workflowId, 'cursor' => $this->cursor, 'speed' => $this->speed];
    }

    public function save()
    {
        // store in cache for simplicity, expire in 1 hour
        cache()->put('replay_session:' . $this->id, $this->toArray(), 3600);
    }

    public static function load(string $id): ?self
    {
        $data = cache()->get('replay_session:' . $id);
        if (!$data) return null;
        $s = new self($data['workflowId'] ?? '', $data['cursor'] ?? '0-0', $data['speed'] ?? 1.0);
        $s->id = $data['id'] ?? $id;
        return $s;
    }

    public function updateCursor(string $cursor)
    {
        $this->cursor = $cursor;
        $this->save();
    }
}
