<?php

namespace App\AI\MetaCivilization\Execution;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AutonomousTreasuryNetwork
{
    protected string $networkId;
    protected array $ledgers;
    protected array $config;
    protected Carbon $createdAt;

    public function __construct(array $config = [])
    {
        $this->networkId = uniqid('autonomous_treasury_', true);
        $this->config = array_merge([
            'settlement_frequency' => 'hourly',
        ], $config);
        $this->ledgers = [];
        $this->createdAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function openLedger(string $accountId, array $metadata = []): array
    {
        $ledger = [
            'account_id' => $accountId,
            'balance' => $metadata['balance'] ?? 0.0,
            'opened_at' => Carbon::now()->toDateTimeString(),
        ];
        $this->ledgers[$accountId] = $ledger;
        Log::info('[AutonomousTreasuryNetwork] Ledger opened', ['account_id' => $accountId]);

        return $ledger;
    }

    public function getLedger(string $accountId): ?array
    {
        return $this->ledgers[$accountId] ?? null;
    }
}
