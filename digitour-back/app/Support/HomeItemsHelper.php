<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Organization;
use App\Models\Pack;
use App\Models\WebContent;
use App\Services\ImageStorageService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class HomeItemsHelper
{
    public static function getItems(Organization $organization): array
    {
        return [
            'events' => self::completeTwoItems(self::events($organization)),
            'packs' => self::completeTwoItems(self::packs($organization)),
            'promotions' => self::completeTwoItems(self::promotions($organization)),
        ];
    }

    private static function events(Organization $organization): Collection
    {
        return Event::query()
            ->with('webContents')
            ->where('softdeleted', false)
            ->where('event_datetime', '>=', Carbon::now('America/Santiago')->startOfDay())
            ->whereHas('business', fn ($query) => self::activeBusinessByOrganization($query, $organization))
            ->inRandomOrder()
            ->limit(2)
            ->get()
            ->map(function ($event) {
                $content = $event->webContents->first();

                return [
                    'id' => (int) $event->id,
                    'business_id' => (int) $event->business_id,
                    'type' => 'event',
                    'label' => 'Eventos',
                    'title' => $content?->title ?? $event->name,
                    'description' => $content?->header ?? $content?->text_1,
                    'image_url' => ImageStorageService::getMainImageUrl(
                        ImagePathHelper::eventBase((int) $event->business_id, (int) $event->id)
                    ),
                ];
            })
            ->values();
    }

    private static function packs(Organization $organization): Collection
    {
        return Pack::query()
            ->with('webContents')
            ->where('softdeleted', false)
            ->whereHas('business', fn ($query) => self::activeBusinessByOrganization($query, $organization))
            ->inRandomOrder()
            ->limit(2)
            ->get()
            ->map(function ($pack) {
                $content = $pack->webContents->first();

                return [
                    'id' => (int) $pack->id,
                    'business_id' => (int) $pack->business_id,
                    'type' => 'pack',
                    'label' => 'Panoramas',
                    'title' => $content?->title ?? $pack->name,
                    'description' => $content?->header ?? $content?->text_1,
                    'image_url' => ImageStorageService::getMainImageUrl(
                        ImagePathHelper::packBase((int) $pack->business_id, (int) $pack->id)
                    ),
                ];
            })
            ->values();
    }

    private static function promotions(Organization $organization): Collection
    {
        return WebContent::query()
            ->whereNotNull('business_id')
            ->whereNotNull('promotions')
            ->whereColumn('slug', DB::raw("CONCAT('business-', business_id, '-promotions')"))
            ->whereHas('business', fn ($query) => self::activeBusinessByOrganization($query, $organization))
            ->get()
            ->flatMap(function ($content) {
                return collect($content->promotions ?? [])
                    ->filter(fn ($promotion) => self::promotionIsActive($promotion))
                    ->map(function ($promotion) use ($content) {
                        $promotionId = (int) ($promotion['id'] ?? 0);
                        $businessId = (int) $content->business_id;

                        return [
                            'id' => $promotionId,
                            'business_id' => $businessId,
                            'type' => 'promotion',
                            'label' => 'Promociones',
                            'title' => $promotion['title'] ?? null,
                            'description' => $promotion['description'] ?? null,
                            'image_url' => ImageStorageService::getMainImageUrl(
                                ImagePathHelper::promotionBase($businessId, $promotionId)
                            ),
                        ];
                    });
            })
            ->shuffle()
            ->take(2)
            ->values();
    }

    private static function promotionIsActive(array $promotion): bool
    {
        $softdeleted = (bool) ($promotion['softdeleted'] ?? false);
        $isUnlimited = (bool) ($promotion['is_unlimited'] ?? false);
        $availablePromotions = (int) ($promotion['available_promotions'] ?? 0);

        return ! $softdeleted && ($isUnlimited || $availablePromotions > 0);
    }

    private static function completeTwoItems(Collection $items): array
    {
        $items = $items->values();

        if ($items->count() === 1) {
            return [
                $items->first(),
                $items->first(),
            ];
        }

        return $items->take(2)->values()->toArray();
    }

    private static function activeBusinessByOrganization($query, Organization $organization): void
    {
        $query->where('organization_id', $organization->id)
            ->whereHas('status', function ($statusQuery) {
                $statusQuery->where('name', 'activo');
            });
    }
}