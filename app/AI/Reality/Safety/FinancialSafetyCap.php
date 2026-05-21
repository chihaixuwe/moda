<?php

namespace App\AI\Reality\Safety;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FinancialSafetyCap
{
    protected string $capId;
    protected float $dailyLimit;
    protected float $weeklyLimit;
    protected float $monthlyLimit;
    protected float $dailySpent;
    protected float $weeklySpent;
    protected float $monthlySpent;
    protected Carbon $dailyResetAt;
    protected Carbon $weeklyResetAt;
    protected Carbon $monthlyResetAt;
    protected array $transactionHistory;
    protected array $config;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->capId = uniqid('financial_cap_', true);
        $this->config = array_merge([
            'daily_limit' => 50000,
            'weekly_limit' => 200000,
            'monthly_limit' => 500000,
        ], $config);

        $this->dailyLimit = $this->config['daily_limit'];
        $this->weeklyLimit = $this->config['weekly_limit'];
        $this->monthlyLimit = $this->config['monthly_limit'];
        $this->dailySpent = 0.0;
        $this->weeklySpent = 0.0;
        $this->monthlySpent = 0.0;
        $this->dailyResetAt = Carbon::now()->endOfDay();
        $this->weeklyResetAt = Carbon::now()->endOfWeek();
        $this->monthlyResetAt = Carbon::now()->endOfMonth();
        $this->transactionHistory = [];
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getCapId(): string
    {
        return $this->capId;
    }

    public function canAfford(array $transaction): bool
    {
        $this->checkAndResetLimits();

        $amount = $transaction['amount'] ?? $transaction['total'] ?? 0;

        Log::info("[FinancialSafetyCap] Checking if can afford transaction", [
            'cap_id' => $this->capId,
            'amount' => $amount,
        ]);

        if ($this->dailySpent + $amount > $this->dailyLimit) {
            Log::warning("[FinancialSafetyCap] Exceeds daily limit", [
                'cap_id' => $this->capId,
                'daily_spent' => $this->dailySpent,
                'amount' => $amount,
                'daily_limit' => $this->dailyLimit,
            ]);
            return false;
        }

        if ($this->weeklySpent + $amount > $this->weeklyLimit) {
            Log::warning("[FinancialSafetyCap] Exceeds weekly limit", [
                'cap_id' => $this->capId,
                'weekly_spent' => $this->weeklySpent,
                'amount' => $amount,
                'weekly_limit' => $this->weeklyLimit,
            ]);
            return false;
        }

        if ($this->monthlySpent + $amount > $this->monthlyLimit) {
            Log::warning("[FinancialSafetyCap] Exceeds monthly limit", [
                'cap_id' => $this->capId,
                'monthly_spent' => $this->monthlySpent,
                'amount' => $amount,
                'monthly_limit' => $this->monthlyLimit,
            ]);
            return false;
        }

        return true;
    }

    public function recordTransaction(array $transaction): array
    {
        $amount = $transaction['amount'] ?? $transaction['total'] ?? 0;

        $record = [
            'transaction_id' => uniqid('transaction_', true),
            'transaction' => $transaction,
            'amount' => $amount,
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->dailySpent += $amount;
        $this->weeklySpent += $amount;
        $this->monthlySpent += $amount;
        $this->transactionHistory[] = $record;
        $this->updatedAt = Carbon::now();

        Log::info("[FinancialSafetyCap] Transaction recorded", $record);

        return $record;
    }

    protected function checkAndResetLimits(): void
    {
        $now = Carbon::now();

        if ($now->greaterThanOrEqualTo($this->dailyResetAt)) {
            $this->dailySpent = 0.0;
            $this->dailyResetAt = Carbon::now()->endOfDay();
            Log::info("[FinancialSafetyCap] Daily limit reset", [
                'cap_id' => $this->capId,
            ]);
        }

        if ($now->greaterThanOrEqualTo($this->weeklyResetAt)) {
            $this->weeklySpent = 0.0;
            $this->weeklyResetAt = Carbon::now()->endOfWeek();
            Log::info("[FinancialSafetyCap] Weekly limit reset", [
                'cap_id' => $this->capId,
            ]);
        }

        if ($now->greaterThanOrEqualTo($this->monthlyResetAt)) {
            $this->monthlySpent = 0.0;
            $this->monthlyResetAt = Carbon::now()->endOfMonth();
            Log::info("[FinancialSafetyCap] Monthly limit reset", [
                'cap_id' => $this->capId,
            ]);
        }
    }

    public function getDailyRemaining(): float
    {
        $this->checkAndResetLimits();
        return max(0, $this->dailyLimit - $this->dailySpent);
    }

    public function getWeeklyRemaining(): float
    {
        $this->checkAndResetLimits();
        return max(0, $this->weeklyLimit - $this->weeklySpent);
    }

    public function getMonthlyRemaining(): float
    {
        $this->checkAndResetLimits();
        return max(0, $this->monthlyLimit - $this->monthlySpent);
    }

    public function getTransactionHistory(): array
    {
        return $this->transactionHistory;
    }

    public function toArray(): array
    {
        $this->checkAndResetLimits();

        return [
            'cap_id' => $this->capId,
            'daily_limit' => $this->dailyLimit,
            'weekly_limit' => $this->weeklyLimit,
            'monthly_limit' => $this->monthlyLimit,
            'daily_spent' => $this->dailySpent,
            'weekly_spent' => $this->weeklySpent,
            'monthly_spent' => $this->monthlySpent,
            'daily_remaining' => $this->getDailyRemaining(),
            'weekly_remaining' => $this->getWeeklyRemaining(),
            'monthly_remaining' => $this->getMonthlyRemaining(),
            'transaction_count' => count($this->transactionHistory),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $this->checkAndResetLimits();

        $text = "【Financial Safety Cap】\n";
        $text .= "Cap ID: {$this->capId}\n";
        $text .= "\nDaily:\n";
        $text .= "  Limit: ¥" . number_format($this->dailyLimit, 2) . "\n";
        $text .= "  Spent: ¥" . number_format($this->dailySpent, 2) . "\n";
        $text .= "  Remaining: ¥" . number_format($this->getDailyRemaining(), 2) . "\n";
        $text .= "\nWeekly:\n";
        $text .= "  Limit: ¥" . number_format($this->weeklyLimit, 2) . "\n";
        $text .= "  Spent: ¥" . number_format($this->weeklySpent, 2) . "\n";
        $text .= "  Remaining: ¥" . number_format($this->getWeeklyRemaining(), 2) . "\n";
        $text .= "\nMonthly:\n";
        $text .= "  Limit: ¥" . number_format($this->monthlyLimit, 2) . "\n";
        $text .= "  Spent: ¥" . number_format($this->monthlySpent, 2) . "\n";
        $text .= "  Remaining: ¥" . number_format($this->getMonthlyRemaining(), 2) . "\n";
        $text .= "\nTransactions: " . count($this->transactionHistory) . "\n";

        return $text;
    }
}
