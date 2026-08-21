<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessRequest;
use App\Http\Requests\UpdateBusinessRequest;
use App\Http\Requests\UpdatePublicProfileRequest;
use App\Services\ImageStorageService;
use App\Support\ImagePathHelper;
use App\Models\Business;
use App\Models\WebContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        // Reemplazado por el helper privado para mantener consistencia limpia
        $galleryImages = $this->getFilteredGalleryImages(
            ImagePathHelper::businessGallery($business->id)
        );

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
                'text_3' => $this->decodeProfileField($profile?->text_3),
                'contact_details' => $this->decodeProfileField($profile?->contact_details), // Incluye automáticamente call_phone
                'social_media' => $this->decodeProfileField($profile?->social_media),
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

    public function updatePublicProfile(UpdatePublicProfileRequest $request, Business $business)
    {
        $validated = $request->validated();

        DB::beginTransaction();

        try {
            if (array_key_exists('category_id', $validated)) {
                $business->category_id = $validated['category_id'];
                $business->save();
            }

            $profile = WebContent::firstOrCreate(
                [
                    'business_id' => $business->id,
                    'slug'        => 'business-' . $business->id . '-public-profile',
                ],
                [
                    'title'           => $business->responsibleUser?->name ?? 'Negocio',
                    'header'          => null,
                    'text_1'          => null,
                    'text_2'          => null,
                    'text_3'          => null,
                    'contact_details' => null,
                    'social_media'    => null,
                ]
            );

            $plainFields = [
                'title',
                'header',
                'text_1',
                'text_2',
            ];

            foreach ($plainFields as $field) {
                if (array_key_exists($field, $validated)) {
                    $profile->{$field} = $validated[$field];
                }
            }

            if (array_key_exists('text_3', $validated)) {
                $profile->text_3 = $this->mergeProfileField(
                    $profile->text_3,
                    $validated['text_3'],
                    [
                        'geolocation_reference',
                        'opening_hours',
                        'physical_address',
                    ]
                );
            }

            if (array_key_exists('contact_details', $validated)) {
                $profile->contact_details = $this->mergeProfileField(
                    $profile->contact_details,
                    $validated['contact_details'],
                    [
                        'phone',
                        'call_phone', // <--- Se añade aquí
                        'email',
                    ]
                );
            }

            if (array_key_exists('social_media', $validated)) {
                $profile->social_media = $this->mergeProfileField(
                    $profile->social_media,
                    $validated['social_media'],
                    [
                        'instagram',
                        'facebook',
                    ]
                );
            }

            if ($profile->isDirty()) {
                $profile->save();
            }

            DB::commit();

            $business->load([
                'category:id,name',
            ]);

            $profile->refresh();

            return $this->success([
                'id'            => (int) $business->id,
                'category_id'   => $business->category_id ? (int) $business->category_id : null,
                'category_name' => $business->category?->name,
                'profile'       => [
                    'title'           => $profile->title,
                    'header'          => $profile->header,
                    'text_1'          => $profile->text_1,
                    'text_2'          => $profile->text_2,
                    'text_3'          => $this->decodeProfileField($profile->text_3),
                    'contact_details' => $this->decodeProfileField($profile->contact_details),
                    'social_media'    => $this->decodeProfileField($profile->social_media),
                    'slug'            => $profile->slug,
                ],
            ], 'Perfil público del negocio actualizado exitosamente.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->error('No se pudo actualizar el perfil público del negocio.', 500);
        }
    }

    public function updatePublicProfileImages(Request $request, Business $business)
    {
        $request->validate([
            'header_image' => 'sometimes|image|mimes:jpg,jpeg,png,webp|max:5120',
            'gallery_images' => 'sometimes|array',
            'gallery_images.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if (! $request->hasFile('header_image') && ! $request->hasFile('gallery_images')) {
            return $this->error('Debe enviar al menos una imagen para actualizar.', 422);
        }

        $headerBasePath = ImagePathHelper::businessHeader($business->id);
        $galleryBasePath = ImagePathHelper::businessGallery($business->id);

        // 1. Manejo de la imagen de portada (Header)
        if ($request->hasFile('header_image')) {
            ImageStorageService::saveMainImage(
                $headerBasePath,
                $request->file('header_image')
            );
        }

        // 2. Manejo y límite de imágenes de galería (Máximo 20)
        if ($request->hasFile('gallery_images')) {
            $existingImages = $this->getFilteredGalleryImages($galleryBasePath);
            $newFilesCount = count($request->file('gallery_images'));

            if (($existingImages->count() + $newFilesCount) > 20) {
                return $this->error(
                    "La galería no puede superar el límite de 20 imágenes. Actualmente tienes {$existingImages->count()} imágenes.",
                    422
                );
            }

            ImageStorageService::saveGalleryImages(
                $galleryBasePath,
                $request->file('gallery_images')
            );
        }

        return $this->success([
            'id' => (int) $business->id,
            'header_image_url' => ImageStorageService::getMainImageUrl($headerBasePath),
            'gallery_images' => $this->getFilteredGalleryImages($galleryBasePath),
        ], 'Imágenes del perfil público actualizadas exitosamente.');
    }

    public function deletePublicProfileImage(Request $request, Business $business)
    {
        $request->validate([
            'type' => 'required|string|in:header,gallery',
            'filename' => 'required_if:type,gallery|string',
        ]);

        $headerBasePath = ImagePathHelper::businessHeader($business->id);
        $galleryBasePath = ImagePathHelper::businessGallery($business->id);

        if ($request->type === 'header') {
            ImageStorageService::deleteExistingMainImage($headerBasePath);

            return $this->success([
                'id' => (int) $business->id,
                'header_image_url' => null,
                'gallery_images' => $this->getFilteredGalleryImages($galleryBasePath),
            ], 'Imagen principal del perfil público eliminada exitosamente.');
        }

        $filename = basename($request->filename);
        $path = "{$galleryBasePath}/{$filename}";

        $deleted = ImageStorageService::deleteFile($path);

        if (! $deleted) {
            return $this->error('No se encontró la imagen de galería indicada.', 404);
        }

        return $this->success([
            'id' => (int) $business->id,
            'header_image_url' => ImageStorageService::getMainImageUrl($headerBasePath),
            'gallery_images' => $this->getFilteredGalleryImages($galleryBasePath),
        ], 'Imagen de galería eliminada exitosamente.');
    }

    //METODOS PRIVADOS PARA AYUDAR CON LA CODIFICACION Y DECODIFICACION
    private function getFilteredGalleryImages(string $galleryBasePath)
    {
        return collect(ImageStorageService::listFiles($galleryBasePath))
            ->filter(fn ($path) => preg_match('/\.(jpg|jpeg|png|webp)$/i', $path))
            ->map(fn ($path) => asset("storage/{$path}"))
            ->values();
    }

    private function decodeProfileField(mixed $value): mixed
    {
        if (is_null($value)) {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return $value;
        }

        $decoded = json_decode($value, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $value;
        }

        return $decoded;
    }

    private function mergeProfileField(
        mixed $currentValue,
        ?array $newValue,
        array $allowedKeys
    ): ?string {
        if (is_null($newValue)) {
            return null;
        }

        $current = $this->decodeProfileField($currentValue);

        if (! is_array($current)) {
            $current = [];
        }

        foreach ($newValue as $key => $value) {
            if (! in_array($key, $allowedKeys, true)) {
                continue;
            }

            if (is_null($value)) {
                unset($current[$key]);
                continue;
            }

            $current[$key] = $value;
        }

        if (empty($current)) {
            return null;
        }

        return json_encode($current, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
