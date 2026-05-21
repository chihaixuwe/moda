<?php

namespace App\AI\Actions;

class ActionPriority
{
    public const LOWEST = 'lowest';
    public const LOW = 'low';
    public const MEDIUM = 'medium';
    public const HIGH = 'high';
    public const HIGHEST = 'highest';
    public const URGENT = 'urgent';
    public const CRITICAL = 'critical';

    protected static array $weights = [
        self::LOWEST => 1,
        self::LOW => 2,
        self::MEDIUM => 3,
        self::HIGH => 4,
        self::HIGHEST => 5,
        self::URGENT => 10,
        self::CRITICAL => 100,
    ];

    public static function getWeight(string $priority): int
    {
        return self::$weights[$priority] ?? self::$weights[self::MEDIUM];
    }

    public static function compare(string $a, string $b): int
    {
        return self::getWeight($b) <=> self::getWeight($a);
    }

    public static function isHigherOrEqual(string $priority, string $threshold): bool
    {
        return self::getWeight($priority) >= self::getWeight($threshold);
    }

    public static function isLowerOrEqual(string $priority, string $threshold): bool
    {
        return self::getWeight($priority) <= self::getWeight($threshold);
    }

    public static function isUrgent(string $priority): bool
    {
        return self::isHigherOrEqual($priority, self::URGENT);
    }

    public static function isCritical(string $priority): bool
    {
        return $priority === self::CRITICAL;
    }

    public static function all(): array
    {
        return [
            self::LOWEST,
            self::LOW,
            self::MEDIUM,
            self::HIGH,
            self::HIGHEST,
            self::URGENT,
            self::CRITICAL,
        ];
    }

    public static function getLabel(string $priority): string
    {
        return match ($priority) {
            self::LOWEST => '最低',
            self::LOW => '低',
            self::MEDIUM => '中',
            self::HIGH => '高',
            self::HIGHEST => '最高',
            self::URGENT => '紧急',
            self::CRITICAL => '关键',
            default => $priority,
        };
    }
}
