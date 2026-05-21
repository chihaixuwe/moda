<?php

namespace App\AI\Browser;

use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class BrowserSessionManager
{
    protected array $sessions = [];

    public function __construct()
    {
        $this->sessions = [];
    }

    public static function make(): self
    {
        return new self();
    }

    public function createSession(string $agentId, array $config = []): string
    {
        $sessionId = uniqid('browser_session_', true);

        $this->sessions[$sessionId] = [
            'session_id' => $sessionId,
            'agent_id' => $agentId,
            'created_at' => Carbon::now()->toDateTimeString(),
            'status' => 'active',
            'cookies' => [],
            'storage' => [],
            'current_url' => null,
            'history' => [],
            'config' => array_merge([
                'headless' => true,
                'stealth_mode' => true,
                'timeout' => 30,
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            ], $config),
        ];

        Log::info("[BrowserSessionManager] Session created", [
            'session_id' => $sessionId,
            'agent_id' => $agentId,
        ]);

        return $sessionId;
    }

    public function getSession(string $sessionId): array
    {
        if (!isset($this->sessions[$sessionId])) {
            throw new Exception("Browser session not found: {$sessionId}");
        }

        return $this->sessions[$sessionId];
    }

    public function updateSession(string $sessionId, array $data): void
    {
        if (!isset($this->sessions[$sessionId])) {
            throw new Exception("Session not found: {$sessionId}");
        }

        $this->sessions[$sessionId] = array_merge(
            $this->sessions[$sessionId],
            $data
        );

        Log::info("[BrowserSessionManager] Session updated", [
            'session_id' => $sessionId,
        ]);
    }

    public function navigate(string $sessionId, string $url): array
    {
        $session = $this->getSession($sessionId);

        $this->sessions[$sessionId]['current_url'] = $url;

        $this->log($sessionId, 'navigate', ['url' => $url]);

        Log::info("[BrowserSessionManager] Navigate", [
            'session_id' => $sessionId,
            'url' => $url,
        ]);

        return [
            'status' => 'success',
            'url' => $url,
            'session_id' => $sessionId,
        ];
    }

    public function execute(string $sessionId, array $command): array
    {
        $session = $this->getSession($sessionId);

        $commandType = $command['type'] ?? 'unknown';

        Log::info("[BrowserSessionManager] Executing command", [
            'session_id' => $sessionId,
            'command_type' => $commandType,
        ]);

        return match ($commandType) {
            'click' => $this->click($sessionId, $command),
            'type' => $this->type($sessionId, $command),
            'wait' => $this->wait($sessionId, $command),
            'extract' => $this->extract($sessionId, $command),
            'navigate' => $this->navigate($sessionId, $command['url'] ?? ''),
            'screenshot' => $this->screenshot($sessionId, $command),
            default => throw new Exception("Unknown browser command: {$commandType}")
        };
    }

    protected function click(string $sessionId, array $command): array
    {
        $selector = $command['selector'] ?? null;
        $x = $command['x'] ?? null;
        $y = $command['y'] ?? null;

        $this->log($sessionId, 'click', [
            'selector' => $selector,
            'x' => $x,
            'y' => $y,
        ]);

        return [
            'status' => 'clicked',
            'selector' => $selector,
            'x' => $x,
            'y' => $y,
            'session_id' => $sessionId,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function type(string $sessionId, array $command): array
    {
        $selector = $command['selector'] ?? null;
        $value = $command['value'] ?? '';
        $clear = $command['clear'] ?? true;

        $this->log($sessionId, 'type', [
            'selector' => $selector,
            'value_length' => strlen($value),
            'clear' => $clear,
        ]);

        return [
            'status' => 'typed',
            'selector' => $selector,
            'value' => $value,
            'session_id' => $sessionId,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function wait(string $sessionId, array $command): array
    {
        $seconds = $command['seconds'] ?? 1;
        $selector = $command['selector'] ?? null;
        $condition = $command['condition'] ?? 'timeout';

        if ($condition === 'timeout') {
            usleep($seconds * 1000000);
        }

        $this->log($sessionId, 'wait', [
            'seconds' => $seconds,
            'condition' => $condition,
            'selector' => $selector,
        ]);

        return [
            'status' => 'waited',
            'seconds' => $seconds,
            'condition' => $condition,
            'session_id' => $sessionId,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function extract(string $sessionId, array $command): array
    {
        $selector = $command['selector'] ?? null;
        $attribute = $command['attribute'] ?? 'text';
        $multiple = $command['multiple'] ?? false;

        $this->log($sessionId, 'extract', [
            'selector' => $selector,
            'attribute' => $attribute,
            'multiple' => $multiple,
        ]);

        return [
            'status' => 'extracted',
            'selector' => $selector,
            'attribute' => $attribute,
            'data' => [
                'mock' => true,
                'selector' => $selector,
                'attribute' => $attribute,
                'extracted_at' => Carbon::now()->toDateTimeString(),
            ],
            'session_id' => $sessionId,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function screenshot(string $sessionId, array $command): array
    {
        $path = $command['path'] ?? null;
        $fullPage = $command['full_page'] ?? false;

        $this->log($sessionId, 'screenshot', [
            'path' => $path,
            'full_page' => $fullPage,
        ]);

        return [
            'status' => 'screenshot_taken',
            'path' => $path,
            'full_page' => $fullPage,
            'session_id' => $sessionId,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function getSessions(): array
    {
        return $this->sessions;
    }

    public function getActiveSessions(): array
    {
        return array_filter($this->sessions, fn($s) => ($s['status'] ?? '') === 'active');
    }

    public function closeSession(string $sessionId): void
    {
        if (!isset($this->sessions[$sessionId])) {
            throw new Exception("Session not found: {$sessionId}");
        }

        $this->sessions[$sessionId]['status'] = 'closed';
        $this->sessions[$sessionId]['closed_at'] = Carbon::now()->toDateTimeString();

        Log::info("[BrowserSessionManager] Session closed", [
            'session_id' => $sessionId,
        ]);
    }

    protected function log(string $sessionId, string $action, array $data): void
    {
        if (!isset($this->sessions[$sessionId])) {
            return;
        }

        $this->sessions[$sessionId]['history'][] = [
            'action' => $action,
            'data' => $data,
            'time' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function toArray(): array
    {
        return [
            'total_sessions' => count($this->sessions),
            'active_sessions' => count($this->getActiveSessions()),
            'sessions' => $this->sessions,
        ];
    }

    public function toText(): string
    {
        $text = "【Browser Session Manager】\n";
        $text .= "总会话数: " . count($this->sessions) . "\n";
        $text .= "活跃会话: " . count($this->getActiveSessions()) . "\n";

        if (count($this->sessions) > 0) {
            $text .= "\n会话列表:\n";
            foreach ($this->sessions as $sessionId => $session) {
                $status = $session['status'] ?? 'unknown';
                $agentId = $session['agent_id'] ?? 'unknown';
                $createdAt = $session['created_at'] ?? '';
                $historyCount = count($session['history'] ?? []);

                $text .= "\n  {$sessionId}\n";
                $text .= "      Agent: {$agentId}\n";
                $text .= "      状态: {$status}\n";
                $text .= "      创建时间: {$createdAt}\n";
                $text .= "      历史记录: {$historyCount} 条\n";
            }
        }

        return $text;
    }
}
