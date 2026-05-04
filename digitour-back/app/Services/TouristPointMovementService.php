<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\DiscountRedemptionHistory;
use App\Models\ItemRedemptionHistory;
use App\Models\Tourist;
use App\Models\WebContent;
use App\Support\ColumnMap;
use Illuminate\Support\Collection;

class TouristPointMovementService
{
    public function getMovements(Tourist $tourist): array
    {
        $assignments = $this->getAssignments($tourist);
        $discountRedemptions = $this->getDiscountRedemptions($tourist);
        $itemRedemptions = $this->getItemRedemptions($tourist);

        $businessNames = $this->getBusinessNames($assignments, $discountRedemptions);

        $rows = collect()
            ->merge($this->formatAssignments($assignments, $businessNames))
            ->merge($this->formatDiscountRedemptions($discountRedemptions, $businessNames))
            ->merge($this->formatItemRedemptions($itemRedemptions))
            ->sortByDesc('datetime')
            ->values()
            ->map(function ($row) {
                unset($row['datetime']);

                return $row;
            });

        return [
            'columns' => $this->getColumns(),
            'rows' => $rows,
        ];
    }

    private function getAssignments(Tourist $tourist): Collection
    {
        return Assignment::with('assignmentType')
            ->where('tourist_id', $tourist->id)
            ->get();
    }

    private function getDiscountRedemptions(Tourist $tourist): Collection
    {
        return DiscountRedemptionHistory::where('tourist_id', $tourist->id)
            ->get();
    }

    private function getItemRedemptions(Tourist $tourist): Collection
    {
        return ItemRedemptionHistory::with('organization')
            ->where('tourist_id', $tourist->id)
            ->get();
    }

    private function getBusinessNames(Collection $assignments, Collection $discountRedemptions): Collection
    {
        $businessIds = collect()
            ->merge($assignments->pluck('business_id'))
            ->merge($discountRedemptions->pluck('business_id'))
            ->filter()
            ->unique()
            ->values();

        return WebContent::whereIn('business_id', $businessIds)
            ->whereNull('pack_id')
            ->whereNull('event_id')
            ->get()
            ->groupBy('business_id')
            ->map(fn ($contents) => $contents->first()->title);
    }

    private function formatAssignments(Collection $assignments, Collection $businessNames): Collection
    {
        return $assignments->map(function ($assignment) use ($businessNames) {
            return [
                'source_name' => $businessNames[$assignment->business_id] ?? 'Sistema Digitour',
                'movement_type' => $assignment->assignmentType->name ?? 'Asignación de puntos',
                'created_at' => $this->formatDate($assignment->created_at),
                'points' => abs((int) $assignment->points),
                'datetime' => $assignment->created_at,
            ];
        });
    }

    private function formatDiscountRedemptions(Collection $discountRedemptions, Collection $businessNames): Collection
    {
        return $discountRedemptions->map(function ($redemption) use ($businessNames) {
            return [
                'source_name' => $businessNames[$redemption->business_id] ?? 'Negocio no definido',
                'movement_type' => 'Canje de promoción',
                'created_at' => $this->formatDate($redemption->created_at),
                'points' => -abs((int) $redemption->points),
                'datetime' => $redemption->created_at,
            ];
        });
    }

    private function formatItemRedemptions(Collection $itemRedemptions): Collection
    {
        return $itemRedemptions->map(function ($redemption) {
            return [
                'source_name' => $redemption->organization->name ?? 'Organización no definida',
                'movement_type' => 'Canje de artículo',
                'created_at' => $this->formatDate($redemption->created_at),
                'points' => -abs((int) $redemption->points),
                'datetime' => $redemption->created_at,
            ];
        });
    }

    private function getColumns(): array
    {
        return ColumnMap::translate('shared', [
            'source_name',
            'movement_type',
            'created_at',
            'points',
        ]);
    }

    private function formatDate($date): ?string
    {
        return $date
            ? $date->timezone('America/Santiago')->format('d/m/Y H:i:s')
            : null;
    }
}