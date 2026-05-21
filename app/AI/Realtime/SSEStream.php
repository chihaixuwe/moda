<?php

namespace App\AI\Realtime;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SSEStream
{
    protected bool $keepAlive = true;
    protected int $heartbeatInterval = 15;
    protected int $lastHeartbeat = 0;
    
    public function __construct()
    {
        Log::info('[SSEStream] Initialized');
    }
    
    public function start(callable $dataProvider, array $options = []): void
    {
        $options = array_merge([
            'heartbeat_interval' => 15,
            'max_duration' => 300,
        ], $options);
        
        $this->heartbeatInterval = $options['heartbeat_interval'];
        $this->lastHeartbeat = time();
        $startTime = time();
        
        $this->sendHeaders();
        
        Log::info('[SSEStream] Starting SSE stream', [
            'heartbeat_interval' => $this->heartbeatInterval,
            'max_duration' => $options['max_duration'],
        ]);
        
        while ($this->keepAlive && (time() - $startTime) < $options['max_duration']) {
            if (connection_aborted()) {
                Log::info('[SSEStream] Client disconnected');
                break;
            }
            
            try {
                $data = call_user_func($dataProvider);
                
                if ($data !== null) {
                    $this->sendEvent('data', $data);
                }
                
                $this->checkHeartbeat();
                
            } catch (\Exception $e) {
                Log::error('[SSEStream] Error in data provider', [
                    'error' => $e->getMessage(),
                ]);
                $this->sendEvent('error', ['message' => $e->getMessage()]);
            }
            
            usleep(500000);
        }
        
        Log::info('[SSEStream] Stream ended');
    }
    
    protected function sendHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');
        
        if (ob_get_level()) {
            ob_end_clean();
        }
    }
    
    public function sendEvent(string $event, $data): void
    {
        $payload = is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE);
        
        echo "event: {$event}\n";
        echo "data: {$payload}\n";
        echo "id: " . uniqid('sse_', true) . "\n";
        echo "\n";
        
        ob_flush();
        flush();
    }
    
    protected function checkHeartbeat(): void
    {
        $now = time();
        
        if ($now - $this->lastHeartbeat >= $this->heartbeatInterval) {
            $this->sendHeartbeat();
            $this->lastHeartbeat = $now;
        }
    }
    
    public function sendHeartbeat(): void
    {
        $this->sendEvent('heartbeat', [
            'timestamp' => Carbon::now()->toDateTimeString(),
        ]);
    }
    
    public function stop(): void
    {
        $this->keepAlive = false;
    }
    
    public static function make(): self
    {
        return new self();
    }
}
