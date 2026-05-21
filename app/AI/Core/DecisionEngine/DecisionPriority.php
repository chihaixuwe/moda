<?php

namespace App\AI\Core\DecisionEngine;

class DecisionPriority
{
    public const CRITICAL = 'critical';
    public const HIGH = 'high';
    public const MEDIUM = 'medium';
    public const LOW = 'low';

    public static function all(): array
    {
        return [
            self::CRITICAL,
            self::HIGH,
            self::MEDIUM,
            self::LOW,
        ];
    }

    public static function getWeight(string $priority): int
    {
        return match ($priority) {
            self::CRITICAL => 4,
            self::HIGH => 3,
            self::MEDIUM => 2,
            self::LOW => 1,
            default => 0,
        };
    }

    public static function compare(string $a, string $b): int
    {
        return self::getWeight($b) - self::getWeight($a);
    }

    public static function isValid(string $priority): bool
    {
        return in_array($priority, self::all(), true);
    }
}
