<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\WebContent;
use App\Services\ImageStorageService;
use App\Support\ImagePathHelper;
use App\Support\PointRuleHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\StorePromotionRequest;
use App\Http\Requests\UpdatePromotionRequest;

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

    public function store(StorePromotionRequest $request, Business $business)
    {
        $validated = $request->validated();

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

            $promotionType = strtolower(trim((string) $validated['promotion_type']));

            $availablePromotions = (int) $validated['available_promotions'];
            $isUnlimited = $availablePromotions === 0;

            if ($promotionType === 'discount') {
                $servicePrice = (int) $validated['service_price'];
                $discountPercentage = (float) $validated['discount_percentage'];

                $discountAmount = PointRuleHelper::calculateDiscountAmount(
                    $servicePrice,
                    $discountPercentage
                );

                $requiredPoints = PointRuleHelper::calculateRequiredPoints($discountAmount);

                $newPromotion = [
                    'id' => $promotionId,
                    'promotion_type' => 'discount',
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'service_price' => $servicePrice,
                    'discount_percentage' => $discountPercentage,
                    'discount_amount' => $discountAmount,
                    'required_points' => $requiredPoints,
                    'highlight_text' => null,
                    'available_promotions' => $availablePromotions,
                    'is_unlimited' => $isUnlimited,
                    'softdeleted' => false,
                ];
            } else {
                $newPromotion = [
                    'id' => $promotionId,
                    'promotion_type' => 'gift',
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'service_price' => null,
                    'discount_percentage' => null,
                    'discount_amount' => 0,
                    'required_points' => (int) $validated['required_points'],
                    'highlight_text' => $validated['highlight_text'],
                    'available_promotions' => $availablePromotions,
                    'is_unlimited' => $isUnlimited,
                    'softdeleted' => false,
                ];
            }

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

    public function update(UpdatePromotionRequest $request, Business $business, int $promotionId)
    {
        $validated = $request->validated();

        try {
            $result = DB::transaction(function () use ($business, $promotionId, $validated) {
                $webContent = $this->getWebContent($business);

                $webContent = WebContent::query()
                    ->where('id', $webContent->id)
                    ->lockForUpdate()
                    ->first();

                $promotions = $webContent->promotions ?? [];

                foreach ($promotions as $key => $promotion) {
                    if ((int) ($promotion['id'] ?? 0) !== (int) $promotionId) {
                        continue;
                    }

                    if ((bool) ($promotion['softdeleted'] ?? false)) {
                        return [
                            'success' => false,
                            'message' => 'No se encontró la promoción.',
                            'code' => 404,
                        ];
                    }

                    $promotionType = strtolower(trim((string) ($promotion['promotion_type'] ?? 'discount')));

                    if ($promotionType === 'discount') {
                        if (array_key_exists('required_points', $validated)) {
                            return [
                                'success' => false,
                                'message' => 'Los puntos requeridos se calculan automáticamente en promociones de descuento.',
                                'code' => 422,
                            ];
                        }

                        if (array_key_exists('highlight_text', $validated)) {
                            return [
                                'success' => false,
                                'message' => 'El texto llamativo se genera automáticamente en promociones de descuento.',
                                'code' => 422,
                            ];
                        }
                    }

                    if ($promotionType === 'gift') {
                        if (array_key_exists('service_price', $validated)) {
                            return [
                                'success' => false,
                                'message' => 'Las promociones tipo regalo no permiten modificar precio de servicio.',
                                'code' => 422,
                            ];
                        }

                        if (array_key_exists('discount_percentage', $validated)) {
                            return [
                                'success' => false,
                                'message' => 'Las promociones tipo regalo no permiten modificar porcentaje de descuento.',
                                'code' => 422,
                            ];
                        }
                    }

                    if (array_key_exists('title', $validated)) {
                        $promotions[$key]['title'] = $validated['title'];
                    }

                    if (array_key_exists('description', $validated)) {
                        $promotions[$key]['description'] = $validated['description'];
                    }

                    if (array_key_exists('available_promotions', $validated)) {
                        $availablePromotions = (int) $validated['available_promotions'];

                        $promotions[$key]['available_promotions'] = $availablePromotions;
                        $promotions[$key]['is_unlimited'] = $availablePromotions === 0;
                    }

                    if ($promotionType === 'discount') {
                        if (array_key_exists('service_price', $validated)) {
                            $promotions[$key]['service_price'] = (int) $validated['service_price'];
                        }

                        if (array_key_exists('discount_percentage', $validated)) {
                            $promotions[$key]['discount_percentage'] = (float) $validated['discount_percentage'];
                        }

                        if (
                            array_key_exists('service_price', $validated) ||
                            array_key_exists('discount_percentage', $validated)
                        ) {
                            $discountAmount = PointRuleHelper::calculateDiscountAmount(
                                $promotions[$key]['service_price'],
                                $promotions[$key]['discount_percentage']
                            );

                            if ($discountAmount <= 0) {
                                return [
                                    'success' => false,
                                    'message' => 'La promoción no genera un descuento válido.',
                                    'code' => 422,
                                ];
                            }

                            $promotions[$key]['discount_amount'] = $discountAmount;
                            $promotions[$key]['required_points'] = PointRuleHelper::calculateRequiredPoints($discountAmount);
                        }
                    }

                    if ($promotionType === 'gift') {
                        if (array_key_exists('required_points', $validated)) {
                            $promotions[$key]['required_points'] = (int) $validated['required_points'];
                        }

                        if (array_key_exists('highlight_text', $validated)) {
                            $promotions[$key]['highlight_text'] = $validated['highlight_text'];
                        }

                        $promotions[$key]['service_price'] = null;
                        $promotions[$key]['discount_percentage'] = null;
                        $promotions[$key]['discount_amount'] = 0;
                    }

                    $webContent->promotions = $promotions;
                    $webContent->save();

                    return [
                        'success' => true,
                        'promotion' => $promotions[$key],
                    ];
                }

                return [
                    'success' => false,
                    'message' => 'No se encontró la promoción.',
                    'code' => 404,
                ];
            });

            if (! $result['success']) {
                return $this->error($result['message'], $result['code']);
            }

            return $this->success(
                $this->formatPromotion($business, $result['promotion']),
                'Promoción actualizada exitosamente.'
            );
        } catch (\Throwable $e) {
            return $this->error('No se pudo actualizar la promoción.', 500);
        }
    }

    public function updateMainImage(Request $request, Business $business, int $promotionId)
    {
        $request->validate([
            'main_image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp,avif', 'max:5120'],
        ], [
            'main_image.required' => 'La imagen principal de la promoción es obligatoria.',
            'main_image.image' => 'El archivo debe ser una imagen válida.',
            'main_image.mimes' => 'La imagen principal debe estar en formato jpg, jpeg, png, webp o avif.',
            'main_image.max' => 'La imagen principal no puede superar los 5 MB.',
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
            ->filter(fn ($promotion) => $this->promotionIsActive($promotion))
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
        $promotionType = strtolower(trim((string) ($promotion['promotion_type'] ?? 'discount')));

        if ($promotionType === 'gift') {
            return (string) ($promotion['highlight_text'] ?? '');
        }

        $requiredPoints = (int) ($promotion['required_points'] ?? 0);
        $discountPercentage = $this->formatDiscountPercentage($promotion['discount_percentage'] ?? 0);

        return "Por tan solo {$requiredPoints} puntos, obtén un {$discountPercentage}% de descuento en esta promoción.";
    }

    private function formatPromotion(Business $business, array $promotion): array
    {
        $promotionId = (int) $promotion['id'];
        $promotionType = strtolower(trim((string) ($promotion['promotion_type'] ?? 'discount')));

        $data = [
            'id' => $promotionId,
            'promotion_type' => $promotionType,
            'title' => $promotion['title'] ?? null,
            'description' => $promotion['description'] ?? null,
            'highlight_text' => $this->buildHighlightText($promotion),
            'required_points' => (int) ($promotion['required_points'] ?? 0),
            'available_promotions' => (int) ($promotion['available_promotions'] ?? 0),
            'is_unlimited' => filter_var(
                $promotion['is_unlimited'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            ),
            'main_image_url' => ImageStorageService::getMainImageUrl(
                ImagePathHelper::promotionBase($business->id, $promotionId)
            ),
        ];

        if ($promotionType === 'discount') {
            $data['service_price'] = (int) ($promotion['service_price'] ?? 0);
            $data['discount_percentage'] = isset($promotion['discount_percentage'])
                ? (float) $promotion['discount_percentage']
                : null;
            $data['discount_amount'] = (int) ($promotion['discount_amount'] ?? 0);
        }

        if ($promotionType === 'gift') {
            $data['service_price'] = null;
            $data['discount_percentage'] = null;
            $data['discount_amount'] = 0;
        }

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
        $promotionType = strtolower(trim((string) ($promotion['promotion_type'] ?? 'discount')));

        $servicePrice = 0;
        $discountPercentage = null;
        $discountAmount = 0;
        $cashAmountToPay = 0;
        $canModifyPricing = false;

        if ($promotionType === 'discount') {
            $servicePrice = (int) ($promotion['service_price'] ?? 0);
            $discountPercentage = isset($promotion['discount_percentage'])
                ? (float) $promotion['discount_percentage']
                : null;
            $discountAmount = (int) ($promotion['discount_amount'] ?? 0);
            $cashAmountToPay = max(0, $servicePrice - $discountAmount);
            $canModifyPricing = true;
        }

        $data = [
            'id' => $promotionId,
            'promotion_type' => $promotionType,
            'title' => $promotion['title'] ?? null,
            'description' => $promotion['description'] ?? null,
            'highlight_text' => $this->buildHighlightText($promotion),
            'service_price' => $servicePrice,
            'discount_percentage' => $discountPercentage,
            'discount_amount' => $discountAmount,
            'required_points' => (int) ($promotion['required_points'] ?? 0),
            'cash_amount_to_pay' => $cashAmountToPay,
            'available_promotions' => (int) ($promotion['available_promotions'] ?? 0),
            'is_unlimited' => filter_var(
                $promotion['is_unlimited'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            ),
            'can_modify_pricing' => $canModifyPricing,
            'main_image_url' => ImageStorageService::getMainImageUrl(
                ImagePathHelper::promotionBase($business->id, $promotionId)
            ),
        ];

        return array_filter($data, fn ($value) => ! is_null($value) && $value !== '');
    }
}