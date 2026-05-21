<?php

namespace App\AI\OpenClaw\Core;

class OpenClawRegistry
{
    private static ?OpenClawRegistry $instance = null;
    private array $agents = [];

    private function __construct() {}

    public static function getInstance(): OpenClawRegistry
    {
        if (static::$instance === null) {
            static::$instance = new OpenClawRegistry();
        }
        return static::$instance;
    }

    public function register(string $name, $agent): void
    {
        $this->agents[$name] = $agent;
    }

    public function get(string $name)
    {
        return $this->agents[$name] ?? null;
    }

    public function all(): array
    {
        return $this->agents;
    }
}
