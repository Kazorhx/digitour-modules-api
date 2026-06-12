<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\WebContent;
use App\Services\ImageStorageService;
use App\Support\ImagePathHelper;
use App\Support\PointRuleHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PromotionController extends BaseApiController
{
    public function index(Business $business)
    {
        $webContent = $this->getWebContent($business);
        $promotions = $webContent->promotions ?? [];

        $rows = [];

        foreach ($promotions as $promotion) {
            if (! $this->promotionIsActive($promotion)) {
                continue;
            }

            $rows[] = $this->formatPromotion($business, $promotion);
        }

        return $this->success($rows, 'Listado de promociones cargado exitosamente.');
    }

    public function store(Request $request, Business $business)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'service_price' => 'required|numeric|min:0',
            'discount_percentage' => 'required|numeric|min:0|max:100',
            'available_promotions' => 'required|integer|min:0',
            'main_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        DB::beginTransaction();

        try {
            $webContent = $this->getWebContent($business);
            $promotions = $webContent->promotions ?? [];

            $lastId = 0;

            foreach ($promotions as $promotion) {
                $currentId = (int) ($promotion['id'] ?? 0);

                if ($currentId > $lastId) {
                    $lastId = $currentId;
                }
            }

            $promotionId = $lastId + 1;

            $discountAmount = PointRuleHelper::calculateDiscountAmount(
                $request->service_price,
                $request->discount_percentage
            );

            $requiredPoints = PointRuleHelper::calculateRequiredPoints($discountAmount);

            $availablePromotions = (int) $request->available_promotions;
            $isUnlimited = $availablePromotions === 0;

            $newPromotion = [
                'id' => $promotionId,
                'title' => $request->title,
                'description' => $request->description,
                'service_price' => (int) $request->service_price,
                'discount_percentage' => (float) $request->discount_percentage,
                'discount_amount' => $discountAmount,
                'required_points' => $requiredPoints,
                'available_promotions' => $availablePromotions,
                'is_unlimited' => $isUnlimited,
                'softdeleted' => false,
            ];

            $promotions[] = $newPromotion;

            $webContent->promotions = $promotions;
            $webContent->save();

            $basePath = ImagePathHelper::promotionBase($business->id, $promotionId);

            ImageStorageService::saveMainImage($basePath, $request->file('main_image'));

            DB::commit();

            return $this->success(
                $this->formatPromotion($business, $newPromotion),
                'Promoción creada exitosamente.',
                201
            );
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->error('No se pudo crear la promoción.', 500);
        }
    }

    public function show(Business $business, int $promotionId)
    {
        $webContent = $this->getWebContent($business);
        $promotions = $webContent->promotions ?? [];

        foreach ($promotions as $promotion) {
            if ((int) ($promotion['id'] ?? 0) !== (int) $promotionId) {
                continue;
            }

            if ((bool) ($promotion['softdeleted'] ?? false)) {
                return $this->error('No se encontró la promoción.', 404);
            }

            return $this->success(
                $this->formatPromotion($business, $promotion),
                'Promoción cargada exitosamente.'
            );
        }

        return $this->error('No se encontró la promoción.', 404);
    }

    public function update(Request $request, Business $business, int $promotionId)
    {
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'service_price' => 'sometimes|required|numeric|min:0',
            'discount_percentage' => 'sometimes|required|numeric|min:0|max:100',
            'available_promotions' => 'sometimes|required|integer|min:0',
        ]);

        $webContent = $this->getWebContent($business);
        $promotions = $webContent->promotions ?? [];

        foreach ($promotions as $key => $promotion) {
            if ((int) ($promotion['id'] ?? 0) !== (int) $promotionId) {
                continue;
            }

            if ((bool) ($promotion['softdeleted'] ?? false)) {
                return $this->error('No se encontró la promoción.', 404);
            }

            if (array_key_exists('title', $validated)) {
                $promotions[$key]['title'] = $validated['title'];
            }

            if (array_key_exists('description', $validated)) {
                $promotions[$key]['description'] = $validated['description'];
            }

            if (array_key_exists('service_price', $validated)) {
                $promotions[$key]['service_price'] = (int) $validated['service_price'];
            }

            if (array_key_exists('discount_percentage', $validated)) {
                $promotions[$key]['discount_percentage'] = (float) $validated['discount_percentage'];
            }

            if (array_key_exists('available_promotions', $validated)) {
                $availablePromotions = (int) $validated['available_promotions'];

                $promotions[$key]['available_promotions'] = $availablePromotions;
                $promotions[$key]['is_unlimited'] = $availablePromotions === 0;
            }

            if (
                isset($promotions[$key]['service_price']) &&
                isset($promotions[$key]['discount_percentage'])
            ) {
                $discountAmount = PointRuleHelper::calculateDiscountAmount(
                    $promotions[$key]['service_price'],
                    $promotions[$key]['discount_percentage']
                );

                $promotions[$key]['discount_amount'] = $discountAmount;
                $promotions[$key]['required_points'] = PointRuleHelper::calculateRequiredPoints($discountAmount);
            }

            $webContent->promotions = $promotions;
            $webContent->save();

            return $this->success(
                $this->formatPromotion($business, $promotions[$key]),
                'Promoción actualizada exitosamente.'
            );
        }

        return $this->error('No se encontró la promoción.', 404);
    }

    public function updateMainImage(Request $request, Business $business, int $promotionId)
    {
        $request->validate([
            'main_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $webContent = $this->getWebContent($business);
        $promotions = $webContent->promotions ?? [];

        foreach ($promotions as $promotion) {
            if ((int) ($promotion['id'] ?? 0) !== (int) $promotionId) {
                continue;
            }

            if ((bool) ($promotion['softdeleted'] ?? false)) {
                return $this->error('No se encontró la promoción.', 404);
            }

            $basePath = ImagePathHelper::promotionBase($business->id, (int) $promotionId);

            ImageStorageService::saveMainImage($basePath, $request->file('main_image'));

            return $this->success([
                'id' => (int) $promotionId,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
            ], 'Imagen principal de la promoción actualizada exitosamente.');
        }

        return $this->error('No se encontró la promoción.', 404);
    }

    public function destroy(Business $business, int $promotionId)
    {
        $webContent = $this->getWebContent($business);
        $promotions = $webContent->promotions ?? [];

        foreach ($promotions as $key => $promotion) {
            if ((int) ($promotion['id'] ?? 0) !== (int) $promotionId) {
                continue;
            }

            $promotions[$key]['softdeleted'] = true;

            $webContent->promotions = $promotions;
            $webContent->save();

            return $this->success(null, 'Promoción eliminada correctamente.');
        }

        return $this->error('No se encontró la promoción.', 404);
    }

    public function restore(Business $business, int $promotionId)
    {
        $webContent = $this->getWebContent($business);
        $promotions = $webContent->promotions ?? [];

        foreach ($promotions as $key => $promotion) {
            if ((int) ($promotion['id'] ?? 0) !== (int) $promotionId) {
                continue;
            }

            $promotions[$key]['softdeleted'] = false;

            $webContent->promotions = $promotions;
            $webContent->save();

            return $this->success(null, 'Promoción restaurada correctamente.');
        }

        return $this->error('No se encontró la promoción.', 404);
    }

    public function availablePromotionsForRedemption(Business $business)
    {
        $webContent = $this->getWebContent($business);
        $promotions = $webContent->promotions ?? [];

        $availablePromotions = collect($promotions)
            ->filter(function ($promotion) {
                $isSoftdeleted = filter_var(
                    $promotion['softdeleted'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                );

                $isUnlimited = filter_var(
                    $promotion['is_unlimited'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                );

                $availablePromotions = (int) ($promotion['available_promotions'] ?? 0);

                return ! $isSoftdeleted && (
                    $isUnlimited || $availablePromotions > 0
                );
            })
            ->map(function ($promotion) use ($business) {
                return $this->formatPromotionForRedemption($business, $promotion);
            })
            ->values();

        return $this->success(
            $availablePromotions,
            'Promociones disponibles para canje cargadas exitosamente.'
        );
    }

    // METODOS PRIVADOS
    private function getWebContent(Business $business): WebContent
    {
        $slug = 'business-' . $business->id . '-promotions';

        $webContent = WebContent::firstOrCreate(
            [
                'business_id' => $business->id,
                'slug' => $slug,
            ],
            [
                'title' => null,
                'header' => null,
                'text_1' => null,
                'text_2' => null,
                'text_3' => null,
                'services' => null,
                'contact_details' => null,
                'social_media' => null,
                'promotions' => [],
                'display_config' => null,
                'organizers' => null,
                'organization_id' => null,
                'pack_id' => null,
                'event_id' => null,
                'template_id' => null,
            ]
        );

        if (! is_array($webContent->promotions)) {
            $webContent->promotions = [];
            $webContent->save();
        }

        return $webContent;
    }

    private function formatDiscountPercentage(int|float|null $percentage): string
    {
        if (is_null($percentage)) {
            return '0';
        }

        return rtrim(rtrim(number_format((float) $percentage, 2, '.', ''), '0'), '.');
    }

    private function buildHighlightText(array $promotion): string
    {
        $requiredPoints = (int) ($promotion['required_points'] ?? 0);
        $discountPercentage = $this->formatDiscountPercentage($promotion['discount_percentage'] ?? 0);

        return "Por tan solo {$requiredPoints} puntos, obtén un {$discountPercentage}% de descuento en esta promoción.";
    }

    private function formatPromotion(Business $business, array $promotion): array
    {
        $promotionId = (int) $promotion['id'];

        $data = [
            'id' => $promotionId,
            'title' => $promotion['title'] ?? null,
            'description' => $promotion['description'] ?? null,
            'highlight_text' => $this->buildHighlightText($promotion),
            'discount_percentage' => $promotion['discount_percentage'] ?? null,
            'required_points' => $promotion['required_points'] ?? null,
            'available_promotions' => (int) ($promotion['available_promotions'] ?? 0),
            'is_unlimited' => (bool) ($promotion['is_unlimited'] ?? true),
            'main_image_url' => ImageStorageService::getMainImageUrl(
                ImagePathHelper::promotionBase($business->id, $promotionId)
            ),
        ];

        return array_filter($data, fn ($value) => ! is_null($value) && $value !== '');
    }

    private function promotionIsActive(array $promotion): bool
    {
        $softdeleted = (bool) ($promotion['softdeleted'] ?? false);
        $isUnlimited = (bool) ($promotion['is_unlimited'] ?? false);
        $availablePromotions = (int) ($promotion['available_promotions'] ?? 0);

        return ! $softdeleted && ($isUnlimited || $availablePromotions > 0);
    }

    private function formatPromotionForRedemption(Business $business, array $promotion): array
    {
        $promotionId = (int) $promotion['id'];

        $servicePrice = (int) ($promotion['service_price'] ?? 0);
        $discountAmount = (int) ($promotion['discount_amount'] ?? 0);
        $cashAmountToPay = max(0, $servicePrice - $discountAmount);

        $data = [
            'id' => $promotionId,
            'title' => $promotion['title'] ?? null,
            'description' => $promotion['description'] ?? null,
            'service_price' => $servicePrice,
            'discount_percentage' => isset($promotion['discount_percentage'])
                ? (float) $promotion['discount_percentage']
                : null,
            'discount_amount' => $discountAmount,
            'required_points' => (int) ($promotion['required_points'] ?? 0),
            'cash_amount_to_pay' => $cashAmountToPay,
            'available_promotions' => (int) ($promotion['available_promotions'] ?? 0),
            'is_unlimited' => filter_var(
                $promotion['is_unlimited'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            ),
            'main_image_url' => ImageStorageService::getMainImageUrl(
                ImagePathHelper::promotionBase($business->id, $promotionId)
            ),
        ];

        return array_filter($data, fn ($value) => ! is_null($value) && $value !== '');
    }
}