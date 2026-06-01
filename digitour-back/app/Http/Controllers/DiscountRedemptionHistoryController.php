<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDiscountRedemptionHistoryRequest;
use App\Http\Requests\UpdateDiscountRedemptionHistoryRequest;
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

    public function redeemPromotion(Business $business, int $promotionId, Tourist $tourist)
    {
        if ((bool) $business->softdeleted === true) {
            return $this->error('Negocio no encontrado.', 404);
        }

        if ((bool) $tourist->softdeleted === true) {
            return $this->error('Turista no encontrado.', 404);
        }

        try {
            $result = DB::transaction(function () use ($business, $promotionId, $tourist) {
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

                $servicePrice = (int) ($promotion['service_price'] ?? 0);
                $discountPercentage = (float) ($promotion['discount_percentage'] ?? 0);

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

                $requiredPoints = PointRuleHelper::calculateRequiredPoints($discountAmount);
                $cashAmountToPay = max(0, $servicePrice - $discountAmount);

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

                if (! $isUnlimited) {
                    $promotions[$promotionKey]['available_promotions'] = $availablePromotions - 1;
                    $promotions[$promotionKey]['is_unlimited'] = false;
                }

                $promotions[$promotionKey]['discount_amount'] = $discountAmount;
                $promotions[$promotionKey]['required_points'] = $requiredPoints;

                $webContent->promotions = $promotions;
                $webContent->save();

                $lockedTourist->decrement('points', $requiredPoints);

                $redemption = DiscountRedemptionHistory::create([
                    'points' => $requiredPoints,
                    'business_id' => $business->id,
                    'tourist_id' => $lockedTourist->id,
                ]);

                $earnedPoints = 0;
                $assignment = null;

                if ($cashAmountToPay > 0) {
                    $purchaseRate = (int) config('points.purchase_rate', 1000);
                    $earnedPoints = (int) ceil($cashAmountToPay / $purchaseRate);

                    if ($earnedPoints > 0) {
                        $lockedTourist->increment('points', $earnedPoints);

                        $assignment = Assignment::create([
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
                    'promotion' => $promotions[$promotionKey],
                    'redemption' => $redemption,
                    'assignment' => $assignment,
                    'tourist' => $lockedTourist->fresh(),
                    'required_points' => $requiredPoints,
                    'discount_amount' => $discountAmount,
                    'cash_amount_to_pay' => $cashAmountToPay,
                    'earned_points' => $earnedPoints,
                ];
            });

            if (! $result['success']) {
                return $this->error($result['message'], $result['code']);
            }

            return $this->success([
                'business_id' => (int) $business->id,
                'tourist_id' => (int) $tourist->id,
                'promotion_id' => (int) $promotionId,
                'points_redeemed' => (int) $result['required_points'],
                'discount_amount' => (int) $result['discount_amount'],
                'cash_amount_to_pay' => (int) $result['cash_amount_to_pay'],
                'points_assigned_by_cash_payment' => (int) $result['earned_points'],
                'tourist_current_points' => (int) $result['tourist']->points,
                'redemption_id' => (int) $result['redemption']->id,
                'assignment_id' => $result['assignment'] ? (int) $result['assignment']->id : null,
            ], 'Promoción canjeada exitosamente.', 201);
        } catch (\Throwable $e) {
            return $this->error('No se pudo canjear la promoción.', 500);
        }
    }
}
