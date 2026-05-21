<?php

namespace App\AI\Core\DecisionEngine;

class DecisionRiskAnalyzer
{
    public const RISK_LOW = 'low';
    public const RISK_MEDIUM = 'medium';
    public const RISK_HIGH = 'high';
    public const RISK_CRITICAL = 'critical';

    public static function all(): array
    {
        return [
            self::RISK_LOW,
            self::RISK_MEDIUM,
            self::RISK_HIGH,
            self::RISK_CRITICAL,
        ];
    }

    public static function analyzeFinancialRisk(float $amount, float $cashOnHand, float $monthlyRevenue = 0): string
    {
        if ($amount <= 0) {
            return self::RISK_LOW;
        }

        $percentageOfCash = $cashOnHand > 0 ? $amount / $cashOnHand : 1;
        $percentageOfRevenue = $monthlyRevenue > 0 ? $amount / $monthlyRevenue : 1;

        if ($percentageOfCash > 0.5 || $percentageOfRevenue > 0.3) {
            return self::RISK_CRITICAL;
        }

        if ($percentageOfCash > 0.3 || $percentageOfRevenue > 0.2) {
            return self::RISK_HIGH;
        }

        if ($percentageOfCash > 0.1 || $percentageOfRevenue > 0.1) {
            return self::RISK_MEDIUM;
        }

        return self::RISK_LOW;
    }

    public static function analyzeInventoryRisk(int $currentStock, int $safetyStock, int $reorderPoint, float $dailySales = 0): string
    {
        if ($dailySales <= 0) {
            $dailySales = 1;
        }

        $daysOfStock = $dailySales > 0 ? $currentStock / $dailySales : 0;

        if ($currentStock <= 0) {
            return self::RISK_CRITICAL;
        }

        if ($currentStock < $reorderPoint) {
            return self::RISK_HIGH;
        }

        if ($currentStock < $safetyStock * 1.5) {
            return self::RISK_MEDIUM;
        }

        return self::RISK_LOW;
    }

    public static function analyzeSupplyChainRisk(int $supplierId, int $lateShipmentCount = 0, int $totalOrders = 0): string
    {
        if ($totalOrders <= 0) {
            return self::RISK_MEDIUM;
        }

        $lateRate = $lateShipmentCount / $totalOrders;

        if ($lateRate > 0.5) {
            return self::RISK_CRITICAL;
        }

        if ($lateRate > 0.3) {
            return self::RISK_HIGH;
        }

        if ($lateRate > 0.1) {
            return self::RISK_MEDIUM;
        }

        return self::RISK_LOW;
    }

    public static function analyzeCustomerRisk(int $customerId, int $unpaidInvoices = 0, float $totalUnpaid = 0, float $creditLimit = 0): string
    {
        if ($creditLimit <= 0) {
            return self::RISK_LOW;
        }

        $creditUtilization = $totalUnpaid / $creditLimit;

        if ($unpaidInvoices > 5 || $creditUtilization > 0.9) {
            return self::RISK_CRITICAL;
        }

        if ($unpaidInvoices > 3 || $creditUtilization > 0.7) {
            return self::RISK_HIGH;
        }

        if ($unpaidInvoices > 1 || $creditUtilization > 0.5) {
            return self::RISK_MEDIUM;
        }

        return self::RISK_LOW;
    }

    public static function analyzeCashFlowRisk(float $currentCash, float $pendingPayables, float $pendingReceivables): string
    {
        $netCashFlow = $currentCash + $pendingReceivables - $pendingPayables;

        if ($netCashFlow < 0) {
            return self::RISK_CRITICAL;
        }

        $cashRatio = $pendingPayables > 0 ? $currentCash / $pendingPayables : 999;

        if ($cashRatio < 0.5) {
            return self::RISK_HIGH;
        }

        if ($cashRatio < 1) {
            return self::RISK_MEDIUM;
        }

        return self::RISK_LOW;
    }

    public static function requiresApproval(string $riskLevel): bool
    {
        return in_array($riskLevel, [self::RISK_HIGH, self::RISK_CRITICAL], true);
    }

    public static function canAutoExecute(string $riskLevel): bool
    {
        return in_array($riskLevel, [self::RISK_LOW, self::RISK_MEDIUM], true);
    }

    public static function getWeight(string $riskLevel): int
    {
        return match ($riskLevel) {
            self::RISK_CRITICAL => 4,
            self::RISK_HIGH => 3,
            self::RISK_MEDIUM => 2,
            self::RISK_LOW => 1,
            default => 0,
        };
    }
}
