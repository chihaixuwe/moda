<?php
namespace App\AI\Replay;

class ReplayTimeline
{
    protected array $frames = [];

    public function __construct(array $frames = [])
    {
        $this->frames = $frames;
    }

    public function sliceByWindow(int $startTs, int $endTs): array
    {
        $out = [];
        foreach ($this->frames as $f) {
            if ($f['timestamp'] >= $startTs && $f['timestamp'] <= $endTs) $out[] = $f;
        }
        return $out;
    }

    public function take(int $count = 100): array
    {
        return array_slice($this->frames, 0, $count);
    }

    public function append(array $frame)
    {
        $this->frames[] = $frame;
    }

    public function toArray()
    {
        return $this->frames;
    }
}
