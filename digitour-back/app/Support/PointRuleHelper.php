<?php

namespace App\Support;

class PointRuleHelper
{
    public static function calculateEarnedPoints(int|float $amount): int
    {
        $rate = (int) config('points.purchase_rate', 1000);

        return (int) ceil($amount / $rate);
    }

    public static function calculateDiscountAmount(int|float $servicePrice, int|float $discountPercentage): float
    {
        return round($servicePrice * ($discountPercentage / 100), 0);
    }

    public static function calculateRequiredPoints(int|float $discountAmount): int
    {
        $redemptionValue = (int) config('points.redemption_value', 25);

        return (int) ceil($discountAmount / $redemptionValue);
    }
}