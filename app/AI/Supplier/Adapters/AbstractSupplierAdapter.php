<?php

namespace App\AI\Supplier\Adapters;

use App\AI\Browser\BrowserSessionManager;
use App\AI\Browser\DOMExecutor;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

abstract class AbstractSupplierAdapter
{
    protected string $adapterId;
    protected ?BrowserSessionManager $browser = null;
    protected ?DOMExecutor $dom = null;
    protected array $session = [];
    protected bool $authenticated = false;
    protected array $metadata;

    public function __construct()
    {
        $this->adapterId = uniqid('supplier_adapter_', true);
        $this->metadata = [];
    }

    public function getAdapterId(): string
    {
        return $this->adapterId;
    }

    public function isAuthenticated(): bool
    {
        return $this->authenticated;
    }

    public function getSession(): array
    {
        return $this->session;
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

    protected function log(string $message, array $context = []): void
    {
        Log::info("[SupplierAdapter] {$message}", array_merge([
            'adapter_id' => $this->adapterId,
        ], $context));
    }

    protected function error(string $message, array $context = []): void
    {
        Log::error("[SupplierAdapter] {$message}", array_merge([
            'adapter_id' => $this->adapterId,
        ], $context));
    }

    protected function retry(callable $fn, int $maxRetries = 3, int $delayMs = 1000): mixed
    {
        $lastException = null;

        for ($i = 0; $i < $maxRetries; $i++) {
            try {
                return $fn();
            } catch (\Exception $e) {
                $lastException = $e;
                $this->error("Attempt " . ($i + 1) . " failed", [
                    'error' => $e->getMessage(),
                ]);

                if ($i < $maxRetries - 1) {
                    usleep($delayMs * 1000);
                }
            }
        }

        throw $lastException;
    }

    protected function failSafe(\Exception $e, string $context = 'operation'): void
    {
        $this->error("Fail safe triggered for {$context}", [
            'error' => $e->getMessage(),
            'exception' => $e->getTraceAsString(),
        ]);
    }

    protected function initBrowser(): void
    {
        if (!$this->browser) {
            $this->browser = BrowserSessionManager::make();
        }
        if (!$this->dom && $this->browser) {
            $this->dom = DOMExecutor::make($this->browser);
        }
    }

    public function toArray(): array
    {
        return [
            'adapter_id' => $this->adapterId,
            'authenticated' => $this->authenticated,
            'session' => $this->session,
            'metadata' => $this->metadata,
        ];
    }

    public function toText(): string
    {
        $text = "【Abstract Supplier Adapter】\n";
        $text .= "Adapter ID: {$this->adapterId}\n";
        $text .= "Authenticated: " . ($this->authenticated ? 'Yes' : 'No') . "\n";
        return $text;
    }
}
