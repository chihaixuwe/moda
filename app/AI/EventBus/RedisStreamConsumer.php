<?php
namespace App\AI\EventBus;

use Illuminate\Support\Facades\Redis;

class RedisStreamConsumer
{
    /**
     * Read from multiple streams using XREAD BLOCK
     * @param array $streamsLastIds associative array: [ 'stream1' => '0', 'stream2' => '$' ]
     * @param int $blockMs milliseconds to block
     * @param int $count max entries per call
     * @return array list of entries: [ ['stream'=>..., 'id'=>..., 'fields'=>[k=>v,...] ], ... ]
     */
    public static function readStreams(array $streamsLastIds, int $blockMs = 5000, int $count = 100)
    {
        try {
            // Redis::xread expects an associative array stream=>id
            $res = Redis::xread($streamsLastIds, $blockMs, $count);
            $out = [];
            if (!$res) return [];
            foreach ($res as $stream => $entries) {
                foreach ($entries as $id => $fields) {
                    $out[] = ['stream' => $stream, 'id' => $id, 'fields' => $fields];
                }
            }
            return $out;
        } catch (\Throwable $e) {
            logger()->error('RedisStreamConsumer readStreams error: ' . $e->getMessage());
            return [];
        }
    }

    // --- Consumer Group utilities ---
    public static function createGroup(string $stream, string $group, string $startId = '0', bool $mkstream = true)
    {
        try {
            // XGROUP CREATE <stream> <group> <startId> [MKSTREAM]
            $args = [$stream, $group, $startId];
            if ($mkstream) {
                // Some Redis clients accept an options array; use raw command via eval
                Redis::command('xgroup', ['CREATE', $stream, $group, $startId, 'MKSTREAM']);
            } else {
                Redis::command('xgroup', ['CREATE', $stream, $group, $startId]);
            }
            return true;
        } catch (\Throwable $e) {
            logger()->warning("createGroup failed: {$e->getMessage()}");
            return false;
        }
    }

    public static function readGroup(string $stream, string $group, string $consumer, int $count = 10, int $blockMs = 5000)
    {
        try {
            // XREADGROUP GROUP <group> <consumer> BLOCK <ms> COUNT <count> STREAMS <stream> >
            $res = Redis::xreadgroup($group, $consumer, [$stream => '>'], $blockMs, $count);
            $out = [];
            if (!$res) return [];
            foreach ($res as $s => $entries) {
                foreach ($entries as $id => $fields) {
                    $out[] = ['stream' => $s, 'id' => $id, 'fields' => $fields];
                }
            }
            return $out;
        } catch (\Throwable $e) {
            logger()->error('RedisStreamConsumer readGroup error: ' . $e->getMessage());
            return [];
        }
    }

    public static function ack(string $stream, string $group, string $id)
    {
        try {
            return Redis::xack($stream, $group, $id);
        } catch (\Throwable $e) {
            logger()->error('RedisStreamConsumer ack error: ' . $e->getMessage());
            return 0;
        }
    }

    public static function pending(string $stream, string $group, string $start = '-', string $end = '+', int $count = 10)
    {
        try {
            // XPENDING <stream> <group> <start> <end> <count>
            $res = Redis::xpending($stream, $group, $start, $end, $count);
            return $res;
        } catch (\Throwable $e) {
            logger()->error('RedisStreamConsumer pending error: ' . $e->getMessage());
            return null;
        }
    }

    public static function claim(string $stream, string $group, string $consumer, int $minIdleMs, array $ids)
    {
        try {
            // XCLAIM <stream> <group> <consumer> <min-idle-ms> <id> [id ...]
            $args = array_merge([$stream, $group, $consumer, $minIdleMs], $ids);
            $res = Redis::xclaim($stream, $group, $consumer, $minIdleMs, $ids);
            $out = [];
            if (!$res) return [];
            foreach ($res as $id => $fields) {
                $out[] = ['stream' => $stream, 'id' => $id, 'fields' => $fields];
            }
            return $out;
        } catch (\Throwable $e) {
            logger()->error('RedisStreamConsumer claim error: ' . $e->getMessage());
            return [];
        }
    }

    public static function xrange(string $stream, string $start = '-', string $end = '+', int $count = 100)
    {
        try {
            $res = Redis::xrange($stream, $start, $end, $count);
            $out = [];
            if (!$res) return [];
            foreach ($res as $id => $fields) {
                $out[] = ['stream' => $stream, 'id' => $id, 'fields' => $fields];
            }
            return $out;
        } catch (\Throwable $e) {
            logger()->error('RedisStreamConsumer xrange error: ' . $e->getMessage());
            return [];
        }
    }
}

