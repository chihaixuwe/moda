<?php

namespace App\AI\Production\Guard;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class BudgetLimiter
{
    protected string $limiterId;
    protected array $config;
    protected float $dailySpent;
    protected float $totalSpent;
    protected array $transactionHistory;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->limiterId = uniqid('budget_limiter_', true);
        $this->config = array_merge([
            'daily_budget' => 1000,
            'total_budget' => 10000,
            'max_single_transaction' => 500,
            'min_cash_reserve' => 500,
        ], $config);
        $this->dailySpent = 0;
        $this->totalSpent = 0;
        $this->transactionHistory = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getLimiterId(): string
    {
        return $this->limiterId;
    }

    public function check(float $amount, float $currentCash): bool
    {
        Log::info("[BudgetLimiter] Checking budget for transaction", [
            'limiter_id' => $this->limiterId,
            'amount' => $amount,
        ]);

        if ($amount > $this->config['max_single_transaction']) {
            Log::warning("[BudgetLimiter] Single transaction exceeds limit", [
                'amount' => $amount,
                'max_single' => $this->config['max_single_transaction'],
            ]);
            return false;
        }

        if (($this->dailySpent + $amount) > $this->config['daily_budget']) {
            Log::warning("[BudgetLimiter] Daily budget would be exceeded", [
                'daily_spent' => $this->dailySpent,
                'amount' => $amount,
                'daily_budget' => $this->config['daily_budget'],
            ]);
            return false;
        }

        if (($this->totalSpent + $amount) > $this->config['total_budget']) {
            Log::warning("[BudgetLimiter] Total budget would be exceeded", [
                'total_spent' => $this->totalSpent,
                'amount' => $amount,
                'total_budget' => $this->config['total_budget'],
            ]);
            return false;
        }

        if (($currentCash - $amount) < $this->config['min_cash_reserve']) {
            Log::warning("[BudgetLimiter] Cash reserve would drop below minimum", [
                'current_cash' => $currentCash,
                'amount' => $amount,
                'min_reserve' => $this->config['min_cash_reserve'],
            ]);
            return false;
        }

        $this->updatedAt = Carbon::now();

        Log::info("[BudgetLimiter] Budget check passed", [
            'amount' => $amount,
        ]);

        return true;
    }

    public function recordTransaction(float $amount, string $type = 'expense'): void
    {
        $transaction = [
            'transaction_id' => uniqid('txn_', true),
            'amount' => $amount,
            'type' => $type,
            'recorded_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->transactionHistory[] = $transaction;
        
        if ($type === 'expense') {
            $this->dailySpent += $amount;
            $this->totalSpent += $amount;
        }

        $this->updatedAt = Carbon::now();

        Log::info("[BudgetLimiter] Transaction recorded", $transaction);
    }

    public function resetDaily(): void
    {
        $this->dailySpent = 0;
        $this->updatedAt = Carbon::now();
        Log::info("[BudgetLimiter] Daily budget reset", [
            'limiter_id' => $this->limiterId,
        ]);
    }

    public function getDailySpent(): float
    {
        return $this->dailySpent;
    }

    public function getTotalSpent(): float
    {
        return $this->totalSpent;
    }

    public function getRemainingDailyBudget(): float
    {
        return max(0, $this->config['daily_budget'] - $this->dailySpent);
    }

    public function getRemainingTotalBudget(): float
    {
        return max(0, $this->config['total_budget'] - $this->totalSpent);
    }

    public function toArray(): array
    {
        return [
            'limiter_id' => $this->limiterId,
            'config' => $this->config,
            'daily_spent' => $this->dailySpent,
            'total_spent' => $this->totalSpent,
            'remaining_daily' => $this->getRemainingDailyBudget(),
            'remaining_total' => $this->getRemainingTotalBudget(),
            'transaction_count' => count($this->transactionHistory),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        return "【Budget Limiter】\n" .
               "Limiter ID: {$this->limiterId}\n" .
               "Daily Budget: ¥{$this->config['daily_budget']} | Spent: ¥{$this->dailySpent} | Remaining: ¥{$this->getRemainingDailyBudget()}\n" .
               "Total Budget: ¥{$this->config['total_budget']} | Spent: ¥{$this->totalSpent} | Remaining: ¥{$this->getRemainingTotalBudget()}\n" .
               "Max Single Transaction: ¥{$this->config['max_single_transaction']}\n" .
               "Min Cash Reserve: ¥{$this->config['min_cash_reserve']}\n";
    }
}
