<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessRequest;
use App\Http\Requests\UpdateBusinessRequest;
use App\Services\ImageStorageService;
use App\Support\ImagePathHelper;
use App\Models\Business;

class BusinessController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Business list retrieved successfully.');
    }

    public function store(StoreBusinessRequest $request)
    {
        return $this->success(null, 'Business created successfully.', 201);
    }

    public function show(Business $business)
    {
        return $this->success($business, 'Business retrieved successfully.');
    }

    public function update(UpdateBusinessRequest $request, Business $business)
    {
        return $this->success($business, 'Business updated successfully.');
    }

    public function destroy(Business $business)
    {
        return $this->success(null, 'Business deleted successfully.');
    }

    public function publicProfile(Business $business)
    {
        $business->load([
            'organization',
            'category',
            'status',
            'webContents' => function ($query) use ($business) {
                $query->where('slug', 'business-' . $business->id . '-public-profile');
            },
        ]);

        $profile = $business->webContents->first();

        $headerImageUrl = ImageStorageService::getMainImageUrl(
            ImagePathHelper::businessHeader($business->id)
        );

        $galleryImages = collect(
            ImageStorageService::listFiles(ImagePathHelper::businessGallery($business->id))
        )
            ->filter(function ($path) {
                return preg_match('/\.(jpg|jpeg|png|webp)$/i', $path);
            })
            ->map(function ($path) {
                return asset('storage/' . $path);
            })
            ->values();

        return $this->success([
            'id' => (int) $business->id,
            'organization' => $business->organization?->name,
            'category' => $business->category?->name,
            'status' => $business->status?->name,
            'profile' => [
                'title' => $profile?->title,
                'header' => $profile?->header,
                'text_1' => $profile?->text_1,
                'text_2' => $profile?->text_2,
                'text_3' => $profile?->text_3,
                'contact_details' => $profile?->contact_details,
                'social_media' => $profile?->social_media,
                'header_image_url' => $headerImageUrl,
                'gallery_images' => $galleryImages,
                'slug' => $profile?->slug,
            ],
        ], 'Perfil público obtenido correctamente.');
    }

    public function indexBusinessProfiles()
    {
        $businesses = Business::query()
            ->with([
                'category:id,name',
                'status:id,name',
                'webContents' => function ($query) {
                    $query->select('id', 'business_id', 'title', 'text_1', 'slug')
                        ->where('softdeleted', false);
                },
            ])
            ->where('softdeleted', false)
            ->whereHas('status', function ($query) {
                $query->where('name', 'activo')
                    ->where('softdeleted', false);
            })
            ->inRandomOrder()
            ->get();

        $profiles = $businesses
            ->map(function ($business) {
                $profileSlug = 'business-' . $business->id . '-public-profile';

                $profile = $business->webContents
                    ->firstWhere('slug', $profileSlug);

                if (! $profile) {
                    return null;
                }

                return [
                    'id' => (int) $business->id,
                    'business_name' => $profile->title,
                    'description' => $profile->text_1,
                    'category_id' => $business->category_id !== null ? (int) $business->category_id : null,
                    'category_name' => $business->category?->name,
                    'main_image_url' => ImageStorageService::getMainImageUrl('businesses/' . $business->id . '/header'),
                ];
            })
            ->filter()
            ->values();

        return $this->success(
            $profiles,
            'Perfiles públicos de negocios cargados exitosamente.'
        );
    }
}
