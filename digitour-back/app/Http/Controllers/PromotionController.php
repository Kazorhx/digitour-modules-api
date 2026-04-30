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
    private function getWebContent(Business $business): WebContent
    {
        return WebContent::firstOrCreate([
            'business_id' => $business->id,
            'event_id' => null,
            'pack_id' => null,
        ], [
            'slug' => "business-{$business->id}-promotions",
            'promotions' => [],
        ]);
    }

    public function index(Business $business)
    {
        $webContent = $this->getWebContent($business);
        $promotions = $webContent->promotions ?? [];

        $rows = [];

        foreach ($promotions as $promotion) {
            if ((bool) ($promotion['softdeleted'] ?? false)) {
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
            'header' => 'nullable|string|max:255',
            'text_1' => 'nullable|string',
            'text_2' => 'nullable|string',
            'service_price' => 'required|numeric|min:0',
            'discount_percentage' => 'required|numeric|min:0|max:100',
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

            $newPromotion = [
                'id' => $promotionId,
                'title' => $request->title,
                'header' => $request->input('header'),
                'text_1' => $request->input('text_1'),
                'text_2' => $request->input('text_2'),
                'service_price' => (int) $request->service_price,
                'discount_percentage' => (float) $request->discount_percentage,
                'discount_amount' => $discountAmount,
                'required_points' => $requiredPoints,
                'softdeleted' => false,
            ];

            $promotions[] = $newPromotion;

            $webContent->promotions = $promotions;
            $webContent->save();

            $basePath = ImagePathHelper::promotionBase($business->id, $promotionId);

            ImageStorageService::saveMainImage($basePath, $request->file('main_image'));

            DB::commit();

            return $this->success([
                ...$newPromotion,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
            ], 'Promoción creada exitosamente.', 201);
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
        $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'header' => 'sometimes|nullable|string|max:255',
            'text_1' => 'sometimes|nullable|string',
            'text_2' => 'sometimes|nullable|string',
            'service_price' => 'sometimes|required|numeric|min:0',
            'discount_percentage' => 'sometimes|required|numeric|min:0|max:100',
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

            if ($request->has('title')) {
                $promotions[$key]['title'] = $request->title;
            }

            if ($request->has('header')) {
                $promotions[$key]['header'] = $request->input('header');
            }

            if ($request->has('text_1')) {
                $promotions[$key]['text_1'] = $request->input('text_1');
            }

            if ($request->has('text_2')) {
                $promotions[$key]['text_2'] = $request->input('text_2');
            }

            if ($request->has('service_price')) {
                $promotions[$key]['service_price'] = (int) $request->service_price;
            }

            if ($request->has('discount_percentage')) {
                $promotions[$key]['discount_percentage'] = (float) $request->discount_percentage;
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

            return $this->success([
                'id' => (int) $promotionId,
                'title' => $promotions[$key]['title'] ?? null,
                'header' => $promotions[$key]['header'] ?? null,
                'text_1' => $promotions[$key]['text_1'] ?? null,
                'text_2' => $promotions[$key]['text_2'] ?? null,
                'service_price' => $promotions[$key]['service_price'] ?? null,
                'discount_percentage' => $promotions[$key]['discount_percentage'] ?? null,
                'discount_amount' => $promotions[$key]['discount_amount'] ?? null,
                'required_points' => $promotions[$key]['required_points'] ?? null,
                'main_image_url' => ImageStorageService::getMainImageUrl(
                    ImagePathHelper::promotionBase($business->id, (int) $promotionId)
                ),
            ], 'Promoción actualizada exitosamente.');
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

    private function formatPromotion(Business $business, array $promotion): array
    {
        $promotionId = (int) $promotion['id'];

        $data = [
            'id' => $promotionId,
            'title' => $promotion['title'] ?? null,
            'header' => $promotion['header'] ?? null,
            'text_1' => $promotion['text_1'] ?? null,
            'text_2' => $promotion['text_2'] ?? null,
            'service_price' => $promotion['service_price'] ?? null,
            'discount_percentage' => $promotion['discount_percentage'] ?? null,
            'discount_amount' => $promotion['discount_amount'] ?? null,
            'required_points' => $promotion['required_points'] ?? null,
            'main_image_url' => ImageStorageService::getMainImageUrl(
                ImagePathHelper::promotionBase($business->id, $promotionId)
            ),
        ];

        return array_filter($data, fn ($value) => ! is_null($value) && $value !== '');
    }
}