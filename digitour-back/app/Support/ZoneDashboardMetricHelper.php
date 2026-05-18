<?php

namespace App\Support;

use App\Models\Tourist;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ZoneDashboardMetricHelper
{
    public static function getMetrics(): array
    {
        $tourists = Tourist::query()
            ->where('softdeleted', false)
            ->select('id', 'birth_year', 'gender', 'commune_id')
            ->get();

        $totalTourists = $tourists->count();

        return [
            'total_tourists' => (int) $totalTourists,
            'age_distribution' => self::getAgeDistribution($tourists),
            'gender_distribution' => self::getGenderDistribution($tourists, $totalTourists),
            'top_communes' => self::getTopCommunes(),
        ];
    }

    private static function getAgeDistribution(Collection $tourists): array
    {
        $currentYear = now('America/Santiago')->year;

        $ageRanges = [
            'young' => [
                'label' => 'Jóvenes',
                'range' => '18 - 29 años',
                'total' => 0,
            ],
            'adults' => [
                'label' => 'Adultos',
                'range' => '30 - 59 años',
                'total' => 0,
            ],
            'older_adults' => [
                'label' => 'Adultos mayores',
                'range' => '60+ años',
                'total' => 0,
            ],
        ];

        foreach ($tourists as $tourist) {
            $birthYear = (int) $tourist->birth_year;

            if ($birthYear < 1900 || $birthYear > $currentYear) {
                continue;
            }

            $age = $currentYear - $birthYear;

            if ($age >= 18 && $age <= 29) {
                $ageRanges['young']['total']++;
                continue;
            }

            if ($age >= 30 && $age <= 59) {
                $ageRanges['adults']['total']++;
                continue;
            }

            if ($age >= 60) {
                $ageRanges['older_adults']['total']++;
            }
        }

        $totalWithAge = collect($ageRanges)->sum('total');

        return collect($ageRanges)
            ->map(function ($range) use ($totalWithAge) {
                return [
                    'label' => $range['label'],
                    'range' => $range['range'],
                    'total' => (int) $range['total'],
                    'percentage' => self::calculatePercentage((int) $range['total'], $totalWithAge),
                ];
            })
            ->values()
            ->toArray();
    }

    private static function getGenderDistribution(Collection $tourists, int $totalTourists): array
    {
        return $tourists
            ->groupBy(function ($tourist) {
                $gender = trim((string) $tourist->gender);

                if ($gender === '') {
                    return 'No informado';
                }

                return ucfirst(mb_strtolower($gender));
            })
            ->map(function ($items, $gender) use ($totalTourists) {
                $total = $items->count();

                return [
                    'label' => $gender,
                    'total' => (int) $total,
                    'percentage' => self::calculatePercentage($total, $totalTourists),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->toArray();
    }

    private static function getTopCommunes(): array
    {
        $totalWithCommune = Tourist::query()
            ->where('tourists.softdeleted', false)
            ->whereNotNull('tourists.commune_id')
            ->count();

        return Tourist::query()
            ->join('communes', 'communes.id', '=', 'tourists.commune_id')
            ->where('tourists.softdeleted', false)
            ->whereNotNull('tourists.commune_id')
            ->select(
                'communes.name as commune',
                DB::raw('COUNT(tourists.id) as total')
            )
            ->groupBy('communes.id', 'communes.name')
            ->orderByDesc('total')
            ->limit(3)
            ->get()
            ->map(function ($item) use ($totalWithCommune) {
                return [
                    'commune' => $item->commune,
                    'total' => (int) $item->total,
                    'percentage' => self::calculatePercentage((int) $item->total, $totalWithCommune),
                ];
            })
            ->toArray();
    }

    private static function calculatePercentage(int $total, int $base): float
    {
        if ($base <= 0) {
            return 0;
        }

        return round(($total * 100) / $base, 2);
    }
}