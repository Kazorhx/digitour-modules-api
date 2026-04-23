<?php

namespace App\Support;

class ImagePathHelper
{

    //ORGANIZATIONS

    public static function organizationBase(int $organizationId): string
    {
        return "organizations/{$organizationId}";
    }

    public static function organizationHeader(int $organizationId): string
    {
        return self::organizationBase($organizationId) . '/header';
    }

    public static function organizationGallery(int $organizationId): string
    {
        return self::organizationBase($organizationId) . '/gallery';
    }

    //BUSINESSES

    public static function businessBase(int $businessId): string
    {
        return "businesses/{$businessId}";
    }

    public static function businessHeader(int $businessId): string
    {
        return self::businessBase($businessId) . '/header';
    }

    public static function businessGallery(int $businessId): string
    {
        return self::businessBase($businessId) . '/gallery';
    }

    public static function businessEvents(int $businessId): string
    {
        return self::businessBase($businessId) . '/events';
    }

    public static function businessPacks(int $businessId): string
    {
        return self::businessBase($businessId) . '/packs';
    }

    public static function businessPromotions(int $businessId): string
    {
        return self::businessBase($businessId) . '/promotions';
    }

    public static function businessServices(int $businessId): string
    {
        return self::businessBase($businessId) . '/services';
    }

    //RESOURCE BASE PATHS

    public static function eventBase(int $businessId, int $eventId): string
    {
        return self::businessEvents($businessId) . "/{$eventId}";
    }

    public static function packBase(int $businessId, int $packId): string
    {
        return self::businessPacks($businessId) . "/{$packId}";
    }

    public static function promotionBase(int $businessId, int $promotionId): string
    {
        return self::businessPromotions($businessId) . "/{$promotionId}";
    }

    public static function serviceBase(int $businessId, int $serviceId): string
    {
        return self::businessServices($businessId) . "/{$serviceId}";
    }

    //FILE HELPERS

    public static function mainImage(string $basePath, string $extension): string
    {
        $extension = ltrim(strtolower($extension), '.');

        return "{$basePath}/main.{$extension}";
    }

    //PUBLIC URL

    public static function storageUrl(string $path): string
    {
        return asset("storage/{$path}");
    }
}