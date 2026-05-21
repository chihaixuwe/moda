<?php

namespace App\AI\RealityIO;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FinanceConnector
{
    protected string $connectorId;
    protected array $config;
    protected float $cashBalance;
    protected array $transactions;
    protected Carbon $createdAt;
    protected Carbon $updatedAt;

    public function __construct(array $config = [])
    {
        $this->connectorId = uniqid('finance_connector_', true);
        $this->config = array_merge([
            'mock_mode' => true,
            'bank_api_url' => env('BANK_API_URL', ''),
            'payment_api_url' => env('PAYMENT_API_URL', ''),
        ], $config);
        $this->cashBalance = 10000000;
        $this->transactions = [];
        $this->createdAt = Carbon::now();
        $this->updatedAt = Carbon::now();
    }

    public static function make(array $config = []): self
    {
        return new self($config);
    }

    public function getConnectorId(): string
    {
        return $this->connectorId;
    }

    public function execute(array $intent): array
    {
        Log::info("[FinanceConnector] Executing finance intent", [
            'connector_id' => $this->connectorId,
            'action' => $intent['action'] ?? 'unknown',
        ]);

        if ($this->config['mock_mode']) {
            return $this->executeMock($intent);
        }

        return $this->executeReal($intent);
    }

    protected function executeMock(array $intent): array
    {
        return match ($intent['action'] ?? 'unknown') {
            'get_cashflow' => $this->getCashFlowMock(),
            'pay_supplier' => $this->paySupplierMock($intent),
            'receive_payment' => $this->receivePaymentMock($intent),
            default => throw new \Exception("Unknown finance action: " . ($intent['action'] ?? 'unknown')),
        };
    }

    protected function executeReal(array $intent): array
    {
        Log::warning("[FinanceConnector] Real finance execution not implemented yet");

        return [
            'status' => 'not_implemented',
            'connector_id' => $this->connectorId,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function getCashFlowMock(): array
    {
        $cashFlow = [
            'inflow' => array_sum(array_column(array_filter($this->transactions, function ($t) {
                return $t['type'] === 'inflow';
            }), 'amount')),
            'outflow' => array_sum(array_column(array_filter($this->transactions, function ($t) {
                return $t['type'] === 'outflow';
            }), 'amount')),
            'net' => $this->cashBalance,
            'transaction_count' => count($this->transactions),
        ];

        $result = [
            'action' => 'get_cashflow',
            'status' => 'completed',
            'cashflow' => $cashFlow,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[FinanceConnector] Cash flow retrieved (mock)", $result);

        return $result;
    }

    protected function paySupplierMock(array $intent): array
    {
        $amount = $intent['amount'] ?? 0;
        $supplier = $intent['supplier'] ?? 'unknown';

        if ($amount > $this->cashBalance) {
            throw new \Exception("Insufficient funds: ¥{$amount} > ¥{$this->cashBalance}");
        }

        $transactionId = uniqid('tx_', true);

        $transaction = [
            'id' => $transactionId,
            'type' => 'outflow',
            'category' => 'supplier_payment',
            'supplier' => $supplier,
            'amount' => $amount,
            'status' => 'completed',
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->transactions[] = $transaction;
        $this->cashBalance -= $amount;
        $this->updatedAt = Carbon::now();

        $result = [
            'action' => 'pay_supplier',
            'status' => 'completed',
            'transaction' => $transaction,
            'new_balance' => $this->cashBalance,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[FinanceConnector] Supplier payment made (mock)", $result);

        return $result;
    }

    protected function receivePaymentMock(array $intent): array
    {
        $amount = $intent['amount'] ?? 0;
        $customer = $intent['customer'] ?? 'unknown';

        $transactionId = uniqid('tx_', true);

        $transaction = [
            'id' => $transactionId,
            'type' => 'inflow',
            'category' => 'customer_payment',
            'customer' => $customer,
            'amount' => $amount,
            'status' => 'completed',
            'created_at' => Carbon::now()->toDateTimeString(),
        ];

        $this->transactions[] = $transaction;
        $this->cashBalance += $amount;
        $this->updatedAt = Carbon::now();

        $result = [
            'action' => 'receive_payment',
            'status' => 'completed',
            'transaction' => $transaction,
            'new_balance' => $this->cashBalance,
            'executed_at' => Carbon::now()->toDateTimeString(),
        ];

        Log::info("[FinanceConnector] Payment received (mock)", $result);

        return $result;
    }

    public function fetch(): array
    {
        return [
            'cash_balance' => $this->cashBalance,
            'transactions' => $this->transactions,
            'fetched_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function toArray(): array
    {
        return [
            'connector_id' => $this->connectorId,
            'config' => $this->config,
            'cash_balance' => $this->cashBalance,
            'transactions_count' => count($this->transactions),
            'created_at' => $this->createdAt->toDateTimeString(),
            'updated_at' => $this->updatedAt->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Finance Connector】\n";
        $text .= "Connector ID: {$this->connectorId}\n";
        $text .= "Mode: " . ($this->config['mock_mode'] ? 'Mock' : 'Real') . "\n";
        $text .= "Cash Balance: ¥" . number_format($this->cashBalance, 2) . "\n";
        $text .= "Transactions: " . count($this->transactions) . "\n";

        return $text;
    }
}
