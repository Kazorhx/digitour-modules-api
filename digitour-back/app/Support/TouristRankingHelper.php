<?php

namespace App\Support;

use App\Models\TouristRanking;

class TouristRankingHelper
{
    public static function getRank(int $rankingPoints): ?string
    {
        foreach (config('rankings.categories') as $rank => $range) {
            $min = (int) $range['min'];
            $max = $range['max'];

            if ($rankingPoints < $min) {
                continue;
            }

            if ($max === null || $rankingPoints <= (int) $max) {
                return $rank;
            }
        }

        return null;
    }

    public static function getRankLabel(?string $rank): ?string
    {
        if ($rank === null) {
            return null;
        }

        return config("rankings.categories.{$rank}.label");
    }

    public static function categories(): array
    {
        return array_keys(config('rankings.categories'));
    }

    public static function categoriesFromHighestToLowest(): array
    {
        return array_reverse(self::categories());
    }

    public static function applyRankRange($query, string $rank): void
    {
        $range = config("rankings.categories.{$rank}");

        $query->where('ranking_points', '>=', (int) $range['min']);

        if ($range['max'] !== null) {
            $query->where('ranking_points', '<=', (int) $range['max']);
        }
    }

    public static function getPositionWithinRank(TouristRanking $touristRanking, string $rank): int
    {
        $rankingPoints = (int) $touristRanking->ranking_points;

        $query = TouristRanking::query();

        self::applyRankRange($query, $rank);

        $previousTourists = $query
            ->where(function ($query) use ($rankingPoints, $touristRanking) {
                $query->where('ranking_points', '>', $rankingPoints)
                    ->orWhere(function ($query) use ($rankingPoints, $touristRanking) {
                        $query->where('ranking_points', $rankingPoints)
                            ->where('tourist_id', '<', $touristRanking->tourist_id);
                    });
            })
            ->count();

        return $previousTourists + 1;
    }

    public static function formatPosition(int $position): string
    {
        return $position . '°';
    }
}