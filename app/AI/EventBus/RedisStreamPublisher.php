<?php
namespace App\AI\EventBus;

use Illuminate\Support\Facades\Redis;

class RedisStreamPublisher
{
    public static function publish(string $stream, array $message)
    {
        // XADD <stream> * field value ...
        try {
            $args = [];
            foreach ($message as $k => $v) {
                $args[] = $k;
                $args[] = is_scalar($v) ? (string)$v : json_encode($v);
            }
            return Redis::xadd($stream, '*', $args);
        } catch (\Throwable $e) {
            logger()->error('RedisStreamPublisher publish error: ' . $e->getMessage());
            return null;
        }
    }
}
