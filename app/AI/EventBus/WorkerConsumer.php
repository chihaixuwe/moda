<?php
namespace App\AI\EventBus;

use Illuminate\Support\Facades\Log;

class WorkerConsumer
{
    protected $stream;
    protected $group;
    protected $consumerId;

    public function __construct(string $stream, string $group, string $consumerId)
    {
        $this->stream = $stream;
        $this->group = $group;
        $this->consumerId = $consumerId;
    }

    public function run(callable $handler)
    {
        // continuous readGroup loop
        while (true) {
            $entries = RedisStreamConsumer::readGroup($this->stream, $this->group, $this->consumerId, 10, 5000);
            if (empty($entries)) {
                // check pending and claim if necessary
                $pending = RedisStreamConsumer::pending($this->stream, $this->group, '-', '+', 10);
                // pending format may vary; for brevity we skip auto-claim here
                continue;
            }

            foreach ($entries as $entry) {
                try {
                    $fields = $entry['fields'] ?? [];
                    $id = $entry['id'];
                    $stream = $entry['stream'];
                    $decoded = [];
                    foreach ($fields as $k => $v) {
                        $decoded[$k] = json_decode($v, true) ?? $v;
                    }
                    // call user handler; ack upon success
                    $ok = (bool)call_user_func($handler, $stream, $id, $decoded);
                    if ($ok) {
                        RedisStreamConsumer::ack($stream, $this->group, $id);
                    } else {
                        // leave in pending for other workers or retry
                        Log::warning("WorkerConsumer processing failed for {$id} on {$stream}");
                    }
                } catch (\Throwable $e) {
                    Log::error('WorkerConsumer run handler error: ' . $e->getMessage());
                }
            }
        }
    }
}
