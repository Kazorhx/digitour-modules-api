<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDiscountRedemptionHistoryRequest;
use App\Http\Requests\UpdateDiscountRedemptionHistoryRequest;
use App\Http\Requests\RedeemPromotionRequest;
use App\Models\Business;
use App\Models\Tourist;
use App\Models\WebContent;
use App\Models\Assignment;
use App\Models\DiscountRedemptionHistory;
use App\Support\PointRuleHelper;
use Illuminate\Support\Facades\DB;


class DiscountRedemptionHistoryController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'DiscountRedemptionHistory list retrieved successfully.');
    }

    public function store(StoreDiscountRedemptionHistoryRequest $request)
    {
        return $this->success(null, 'DiscountRedemptionHistory created successfully.', 201);
    }

    public function show(DiscountRedemptionHistory $discountRedemptionHistory)
    {
        return $this->success($discountRedemptionHistory, 'DiscountRedemptionHistory retrieved successfully.');
    }

    public function update(UpdateDiscountRedemptionHistoryRequest $request, DiscountRedemptionHistory $discountRedemptionHistory)
    {
        return $this->success($discountRedemptionHistory, 'DiscountRedemptionHistory updated successfully.');
    }

    public function destroy(DiscountRedemptionHistory $discountRedemptionHistory)
    {
        return $this->success(null, 'DiscountRedemptionHistory deleted successfully.');
    }

    public function redeemPromotion(RedeemPromotionRequest $request, Business $business, int $promotionId, Tourist $tourist)
    {
        if ((bool) $business->softdeleted === true) {
            return $this->error('Negocio no encontrado.', 404);
        }

        if ((bool) $tourist->softdeleted === true) {
            return $this->error('Turista no encontrado.', 404);
        }

        $validated = $request->validated();

        $hasCustomPricing = array_key_exists('custom_service_price', $validated)
            || array_key_exists('custom_discount_percentage', $validated);

        $definePermanent = filter_var(
            $validated['define_permanent'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        try {
            $result = DB::transaction(function () use ($business, $promotionId, $tourist, $validated, $hasCustomPricing, $definePermanent) {
                $lockedTourist = Tourist::query()
                    ->where('id', $tourist->id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedTourist) {
                    return [
                        'success' => false,
                        'message' => 'Turista no encontrado.',
                        'code' => 404,
                    ];
                }

                $slug = 'business-' . $business->id . '-promotions';

                $webContent = WebContent::query()
                    ->where('business_id', $business->id)
                    ->where('slug', $slug)
                    ->lockForUpdate()
                    ->first();

                if (! $webContent || ! is_array($webContent->promotions)) {
                    return [
                        'success' => false,
                        'message' => 'No se encontraron promociones para este negocio.',
                        'code' => 404,
                    ];
                }

                $promotions = $webContent->promotions;
                $promotionKey = null;
                $promotion = null;

                foreach ($promotions as $key => $item) {
                    if ((int) ($item['id'] ?? 0) === (int) $promotionId) {
                        $promotionKey = $key;
                        $promotion = $item;
                        break;
                    }
                }

                if ($promotionKey === null || ! $promotion) {
                    return [
                        'success' => false,
                        'message' => 'No se encontró la promoción.',
                        'code' => 404,
                    ];
                }

                if ((bool) ($promotion['softdeleted'] ?? false) === true) {
                    return [
                        'success' => false,
                        'message' => 'No se encontró la promoción.',
                        'code' => 404,
                    ];
                }

                $promotionType = strtolower(trim((string) ($promotion['promotion_type'] ?? 'discount')));

                if ($promotionType === 'gift' && $hasCustomPricing) {
                    return [
                        'success' => false,
                        'message' => 'Las promociones tipo regalo no permiten modificar precio ni porcentaje de descuento.',
                        'code' => 422,
                    ];
                }

                if ($promotionType === 'gift') {
                    $discountAmount = 0;
                    $requiredPoints = (int) ($promotion['required_points'] ?? 0);
                    $cashAmountToPay = 0;

                    if ($requiredPoints <= 0) {
                        return [
                            'success' => false,
                            'message' => 'La promoción tipo regalo no tiene puntos requeridos válidos.',
                            'code' => 422,
                        ];
                    }
                } else {
                    $servicePrice = $hasCustomPricing
                        ? (int) $validated['custom_service_price']
                        : (int) ($promotion['service_price'] ?? 0);

                    $discountPercentage = $hasCustomPricing
                        ? (float) $validated['custom_discount_percentage']
                        : (float) ($promotion['discount_percentage'] ?? 0);

                    if ($servicePrice <= 0) {
                        return [
                            'success' => false,
                            'message' => 'La promoción no tiene un precio de servicio válido.',
                            'code' => 422,
                        ];
                    }

                    if ($discountPercentage < 0 || $discountPercentage > 100) {
                        return [
                            'success' => false,
                            'message' => 'La promoción no tiene un porcentaje de descuento válido.',
                            'code' => 422,
                        ];
                    }

                    $discountAmount = PointRuleHelper::calculateDiscountAmount(
                        $servicePrice,
                        $discountPercentage
                    );

                    if ($discountAmount <= 0) {
                        return [
                            'success' => false,
                            'message' => 'La promoción no genera un descuento válido.',
                            'code' => 422,
                        ];
                    }

                    $requiredPoints = PointRuleHelper::calculateRequiredPoints($discountAmount);
                    $cashAmountToPay = max(0, $servicePrice - $discountAmount);
                }

                if ((int) $lockedTourist->points < $requiredPoints) {
                    return [
                        'success' => false,
                        'message' => 'El turista no tiene puntos suficientes para canjear esta promoción.',
                        'code' => 422,
                    ];
                }

                $isUnlimited = filter_var(
                    $promotion['is_unlimited'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                );

                $availablePromotions = (int) ($promotion['available_promotions'] ?? 0);

                if (! $isUnlimited && $availablePromotions <= 0) {
                    return [
                        'success' => false,
                        'message' => 'La promoción no tiene canjes disponibles.',
                        'code' => 422,
                    ];
                }

                $shouldSavePromotions = false;

                if (! $isUnlimited) {
                    $promotions[$promotionKey]['available_promotions'] = $availablePromotions - 1;
                    $promotions[$promotionKey]['is_unlimited'] = false;
                    $shouldSavePromotions = true;
                }

                if ($promotionType === 'discount') {
                    if ($hasCustomPricing && $definePermanent) {
                        $promotions[$promotionKey]['service_price'] = $servicePrice;
                        $promotions[$promotionKey]['discount_percentage'] = $discountPercentage;
                        $promotions[$promotionKey]['discount_amount'] = $discountAmount;
                        $promotions[$promotionKey]['required_points'] = $requiredPoints;

                        $shouldSavePromotions = true;
                    }

                    if (! $hasCustomPricing) {
                        $promotions[$promotionKey]['discount_amount'] = $discountAmount;
                        $promotions[$promotionKey]['required_points'] = $requiredPoints;

                        $shouldSavePromotions = true;
                    }
                }

                if ($shouldSavePromotions) {
                    $webContent->promotions = $promotions;
                    $webContent->save();
                }

                $lockedTourist->decrement('points', $requiredPoints);

                $redemption = DiscountRedemptionHistory::create([
                    'points' => $requiredPoints,
                    'business_id' => $business->id,
                    'tourist_id' => $lockedTourist->id,
                ]);

                $earnedPoints = 0;

                if ($cashAmountToPay > 0) {
                    $earnedPoints = PointRuleHelper::calculateEarnedPoints($cashAmountToPay);

                    if ($earnedPoints > 0) {
                        $lockedTourist->increment('points', $earnedPoints);

                        Assignment::create([
                            'points' => $earnedPoints,
                            'source_amount' => $cashAmountToPay,
                            'business_id' => $business->id,
                            'tourist_id' => $lockedTourist->id,
                            'referrer_tourist_id' => null,
                            'assignment_type_id' => 2,
                        ]);
                    }
                }

                return [
                    'success' => true,
                    'promotion_type' => $promotionType,
                    'redemption_id' => (int) $redemption->id,
                    'required_points' => (int) $requiredPoints,
                    'discount_amount' => (int) $discountAmount,
                    'cash_amount_to_pay' => (int) $cashAmountToPay,
                    'earned_points' => (int) $earnedPoints,
                    'tourist_current_points' => (int) $lockedTourist->fresh()->points,
                    'custom_pricing_applied' => $promotionType === 'discount' && $hasCustomPricing,
                    'defined_permanently' => $promotionType === 'discount' && $hasCustomPricing && $definePermanent,
                ];
            });

            if (! $result['success']) {
                return $this->error($result['message'], $result['code']);
            }

            return $this->success([
                'promotion_id' => (int) $promotionId,
                'promotion_type' => $result['promotion_type'],
                'points_redeemed' => (int) $result['required_points'],
                'discount_amount' => (int) $result['discount_amount'],
                'cash_amount_to_pay' => (int) $result['cash_amount_to_pay'],
                'points_assigned_by_cash_payment' => (int) $result['earned_points'],
                'tourist_current_points' => (int) $result['tourist_current_points'],
                'redemption_id' => (int) $result['redemption_id'],
                'custom_pricing_applied' => (bool) $result['custom_pricing_applied'],
                'defined_permanently' => (bool) $result['defined_permanently'],
            ], 'Promoción canjeada exitosamente.', 201);
        } catch (\Throwable $e) {
            return $this->error('No se pudo canjear la promoción.', 500);
        }
    }
}
