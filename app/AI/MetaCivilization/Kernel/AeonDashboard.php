<?php

namespace App\AI\MetaCivilization\Kernel;

use Carbon\Carbon;

class AeonDashboard
{
    protected OmniversalIntelligenceKernel $kernel;
    protected array $events;
    protected bool $active;

    public function __construct(OmniversalIntelligenceKernel $kernel)
    {
        $this->kernel = $kernel;
        $this->events = [];
        $this->active = true;
    }

    public static function make(OmniversalIntelligenceKernel $kernel): self
    {
        return new self($kernel);
    }

    public function getOverview(): array
    {
        return [
            'kernel_id' => $this->kernel->getKernelId(),
            'paused' => $this->kernel->isPaused(),
            'tick_count' => count($this->kernel->getTickHistory()),
            'last_tick' => $this->getLastTickTimestamp(),
            'active' => $this->active,
        ];
    }

    public function getLastTickTimestamp(): ?string
    {
        $history = $this->kernel->getTickHistory();
        if (empty($history)) {
            return null;
        }

        return $history[array_key_last($history)]['timestamp'] ?? null;
    }

    public function triggerTick(array $signals = []): array
    {
        $response = $this->kernel->tick($signals);
        $this->events[] = [
            'event' => 'tick.triggered',
            'timestamp' => Carbon::now()->toDateTimeString(),
            'payload' => $response,
        ];

        return $response;
    }

    public function pause(): self
    {
        $this->active = false;
        $this->kernel->pause();
        return $this;
    }

    public function resume(): self
    {
        $this->active = true;
        $this->kernel->resume();
        return $this;
    }

    public function getControlPanel(): array
    {
        return [
            'status' => $this->active ? 'running' : 'paused',
            'tick_count' => count($this->kernel->getTickHistory()),
            'kernel_status' => $this->kernel->getStatus(),
        ];
    }

    public function getEvents(): array
    {
        return $this->events;
    }
}
