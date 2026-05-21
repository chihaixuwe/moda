<?php

namespace App\AI\Browser;

use Carbon\Carbon;

class BrowserContext
{
    protected string $contextId;
    protected string $sessionId;
    protected ?string $currentUrl = null;
    protected array $cookies = [];
    protected array $localStorage = [];
    protected array $sessionStorage = [];
    protected array $history = [];
    protected array $metadata = [];
    protected ?Carbon $createdAt = null;
    protected ?Carbon $lastAccessedAt = null;

    public function __construct(string $sessionId)
    {
        $this->contextId = uniqid('browser_context_', true);
        $this->sessionId = $sessionId;
        $this->createdAt = Carbon::now();
        $this->lastAccessedAt = Carbon::now();
    }

    public static function make(string $sessionId): self
    {
        return new self($sessionId);
    }

    public function getContextId(): string
    {
        return $this->contextId;
    }

    public function getSessionId(): string
    {
        return $this->sessionId;
    }

    public function getCurrentUrl(): ?string
    {
        $this->lastAccessedAt = Carbon::now();
        return $this->currentUrl;
    }

    public function setCurrentUrl(string $url): self
    {
        $this->currentUrl = $url;
        $this->lastAccessedAt = Carbon::now();
        $this->history[] = [
            'type' => 'url_change',
            'url' => $url,
            'time' => Carbon::now()->toDateTimeString(),
        ];
        return $this;
    }

    public function getCookies(): array
    {
        $this->lastAccessedAt = Carbon::now();
        return $this->cookies;
    }

    public function setCookies(array $cookies): self
    {
        $this->cookies = $cookies;
        $this->lastAccessedAt = Carbon::now();
        return $this;
    }

    public function addCookie(string $name, string $value, array $options = []): self
    {
        $this->cookies[$name] = [
            'name' => $name,
            'value' => $value,
            'options' => $options,
            'added_at' => Carbon::now()->toDateTimeString(),
        ];
        $this->lastAccessedAt = Carbon::now();
        return $this;
    }

    public function getCookie(string $name): ?array
    {
        $this->lastAccessedAt = Carbon::now();
        return $this->cookies[$name] ?? null;
    }

    public function getLocalStorage(): array
    {
        $this->lastAccessedAt = Carbon::now();
        return $this->localStorage;
    }

    public function setLocalStorage(array $storage): self
    {
        $this->localStorage = $storage;
        $this->lastAccessedAt = Carbon::now();
        return $this;
    }

    public function getLocalStorageItem(string $key): mixed
    {
        $this->lastAccessedAt = Carbon::now();
        return $this->localStorage[$key] ?? null;
    }

    public function setLocalStorageItem(string $key, mixed $value): self
    {
        $this->localStorage[$key] = $value;
        $this->lastAccessedAt = Carbon::now();
        return $this;
    }

    public function getSessionStorage(): array
    {
        $this->lastAccessedAt = Carbon::now();
        return $this->sessionStorage;
    }

    public function setSessionStorage(array $storage): self
    {
        $this->sessionStorage = $storage;
        $this->lastAccessedAt = Carbon::now();
        return $this;
    }

    public function getSessionStorageItem(string $key): mixed
    {
        $this->lastAccessedAt = Carbon::now();
        return $this->sessionStorage[$key] ?? null;
    }

    public function setSessionStorageItem(string $key, mixed $value): self
    {
        $this->sessionStorage[$key] = $value;
        $this->lastAccessedAt = Carbon::now();
        return $this;
    }

    public function getHistory(): array
    {
        return $this->history;
    }

    public function addHistory(string $type, array $data): self
    {
        $this->history[] = [
            'type' => $type,
            'data' => $data,
            'time' => Carbon::now()->toDateTimeString(),
        ];
        $this->lastAccessedAt = Carbon::now();
        return $this;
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

    public function addMetadata(string $key, mixed $value): self
    {
        $this->metadata[$key] = $value;
        return $this;
    }

    public function getCreatedAt(): ?Carbon
    {
        return $this->createdAt;
    }

    public function getLastAccessedAt(): ?Carbon
    {
        return $this->lastAccessedAt;
    }

    public function getAge(): string
    {
        if (!$this->createdAt) {
            return 'unknown';
        }
        return $this->createdAt->diffForHumans(Carbon::now());
    }

    public function toArray(): array
    {
        return [
            'context_id' => $this->contextId,
            'session_id' => $this->sessionId,
            'current_url' => $this->currentUrl,
            'cookies_count' => count($this->cookies),
            'local_storage_count' => count($this->localStorage),
            'session_storage_count' => count($this->sessionStorage),
            'history_count' => count($this->history),
            'created_at' => $this->createdAt?->toDateTimeString(),
            'last_accessed_at' => $this->lastAccessedAt?->toDateTimeString(),
            'age' => $this->getAge(),
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Browser Context】\n";
        $text .= "Context ID: {$this->contextId}\n";
        $text .= "Session ID: {$this->sessionId}\n";
        $text .= "当前 URL: {$this->currentUrl}\n";
        $text .= "Cookies: " . count($this->cookies) . "\n";
        $text .= "Local Storage: " . count($this->localStorage) . "\n";
        $text .= "Session Storage: " . count($this->sessionStorage) . "\n";
        $text .= "历史记录: " . count($this->history) . "\n";
        $text .= "创建时间: {$this->createdAt?->toDateTimeString()}\n";
        $text .= "最后访问: {$this->lastAccessedAt?->toDateTimeString()}\n";
        $text .= "存在时间: {$this->getAge()}\n";
        return $text;
    }
}
