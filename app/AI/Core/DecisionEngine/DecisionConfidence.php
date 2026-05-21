<?php

namespace App\AI\Core\DecisionEngine;

class DecisionConfidence
{
    public const CONFIDENCE_AUTO_EXECUTE_MIN = 90;
    public const CONFIDENCE_REQUEST_CONFIRM_MIN = 70;
    public const CONFIDENCE_SUGGEST_ONLY_MIN = 50;

    public const ACTION_AUTO_EXECUTE = 'auto_execute';
    public const ACTION_REQUEST_CONFIRM = 'request_confirm';
    public const ACTION_SUGGEST_ONLY = 'suggest_only';
    public const ACTION_NO_ACTION = 'no_action';

    public static function calculate(int $confidence): string
    {
        if ($confidence >= self::CONFIDENCE_AUTO_EXECUTE_MIN) {
            return self::ACTION_AUTO_EXECUTE;
        }

        if ($confidence >= self::CONFIDENCE_REQUEST_CONFIRM_MIN) {
            return self::ACTION_REQUEST_CONFIRM;
        }

        if ($confidence >= self::CONFIDENCE_SUGGEST_ONLY_MIN) {
            return self::ACTION_SUGGEST_ONLY;
        }

        return self::ACTION_NO_ACTION;
    }

    public static function canAutoExecute(int $confidence): bool
    {
        return $confidence >= self::CONFIDENCE_AUTO_EXECUTE_MIN;
    }

    public static function shouldRequestConfirm(int $confidence): bool
    {
        return $confidence >= self::CONFIDENCE_REQUEST_CONFIRM_MIN && $confidence < self::CONFIDENCE_AUTO_EXECUTE_MIN;
    }

    public static function isSuggestOnly(int $confidence): bool
    {
        return $confidence >= self::CONFIDENCE_SUGGEST_ONLY_MIN && $confidence < self::CONFIDENCE_REQUEST_CONFIRM_MIN;
    }

    public static function shouldNotAct(int $confidence): bool
    {
        return $confidence < self::CONFIDENCE_SUGGEST_ONLY_MIN;
    }

    public static function getLabel(int $confidence): string
    {
        if ($confidence >= 90) {
            return '极高';
        }

        if ($confidence >= 70) {
            return '高';
        }

        if ($confidence >= 50) {
            return '中';
        }

        return '低';
    }

    public static function validate(int $confidence): bool
    {
        return $confidence >= 0 && $confidence <= 100;
    }

    public static function fromData(array $factors): int
    {
        $totalWeight = 0;
        $weightedScore = 0;

        foreach ($factors as $factor) {
            $weight = $factor['weight'] ?? 1;
            $score = $factor['score'] ?? 0;
            $totalWeight += $weight;
            $weightedScore += $score * $weight;
        }

        if ($totalWeight <= 0) {
            return 0;
        }

        $confidence = (int)round(($weightedScore / $totalWeight) * 100);

        return max(0, min(100, $confidence));
    }
}
