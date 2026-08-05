<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\WebContent;
use App\Services\ImageStorageService;
use App\Support\ImagePathHelper;
use Illuminate\Http\Request;

class ServiceController extends BaseApiController
{
    public function index(Business $business)
    {
        $webContent = $this->getWebContent($business);
        $services = $webContent->services ?? [];

        $rows = [];

        foreach ($services as $service) {
            if ((bool) ($service['softdeleted'] ?? false)) {
                continue;
            }

            $rows[] = $this->formatService($business, $service);
        }

        return $this->success($rows, 'Listado de servicios cargado exitosamente.');
    }

    public function store(Request $request, Business $business)
    {
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'main_image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp,avif', 'max:5120'],
        ], [
            'title.required' => 'El título del servicio es obligatorio.',
            'title.string' => 'El título del servicio debe ser un texto válido.',
            'title.max' => 'El título del servicio no puede superar los 255 caracteres.',
            'description.required' => 'La descripción del servicio es obligatoria.',
            'description.string' => 'La descripción del servicio debe ser un texto válido.',          
            'main_image.required' => 'La imagen principal del servicio es obligatoria.',
            'main_image.image' => 'El archivo debe ser una imagen válida.',
            'main_image.mimes' => 'La imagen principal debe estar en formato jpg, jpeg, png, webp o avif.',
            'main_image.max' => 'La imagen principal no puede superar los 5 MB.',
        ]);

        $webContent = $this->getWebContent($business);
        $services = $webContent->services ?? [];

        $lastId = 0;

        foreach ($services as $service) {
            $currentId = (int) ($service['id'] ?? 0);
            if ($currentId > $lastId) {
                $lastId = $currentId;
            }
        }

        $serviceId = $lastId + 1;

        $newService = [
            'id' => $serviceId,
            'title' => $request->title,
            'description' => $request->description,
            'softdeleted' => false,
        ];

        $services[] = $newService;

        $webContent->services = $services;
        $webContent->save();

        $basePath = ImagePathHelper::serviceBase($business->id, $serviceId);

        ImageStorageService::saveMainImage($basePath, $request->file('main_image'));

        return $this->success(
            $this->formatService($business, $newService),
            'Servicio creado exitosamente.',
            201
        );
    }

    public function show(Business $business, int $serviceId)
    {
        $webContent = $this->getWebContent($business);
        $services = $webContent->services ?? [];

        foreach ($services as $service) {
            if ((int) ($service['id'] ?? 0) !== (int) $serviceId) {
                continue;
            }

            if ((bool) ($service['softdeleted'] ?? false)) {
                return $this->error('No se encontró el servicio.', 404);
            }

            return $this->success(
                $this->formatService($business, $service),
                'Servicio cargado exitosamente.'
            );
        }

        return $this->error('No se encontró el servicio.', 404);
    }

    public function update(Request $request, Business $business, int $serviceId)
    {
        $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
        ]);

        $webContent = $this->getWebContent($business);
        $services = $webContent->services ?? [];

        foreach ($services as $key => $service) {
            if ((int) ($service['id'] ?? 0) !== (int) $serviceId) {
                continue;
            }

            if ((bool) ($service['softdeleted'] ?? false)) {
                return $this->error('No se encontró el servicio.', 404);
            }

            if ($request->has('title')) {
                $services[$key]['title'] = $request->title;
            }

            if ($request->has('description')) {
                $services[$key]['description'] = $request->description;
            }

            $webContent->services = $services;
            $webContent->save();

            return $this->success(
                $this->formatService($business, $services[$key]),
                'Servicio actualizado exitosamente.'
            );
        }

        return $this->error('No se encontró el servicio.', 404);
    }

    public function updateMainImage(Request $request, Business $business, int $serviceId)
    {
        $request->validate([
            'main_image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp,avif', 'max:5120'],
        ], [
            'main_image.required' => 'La imagen principal del servicio es obligatoria.',
            'main_image.image' => 'El archivo debe ser una imagen válida.',
            'main_image.mimes' => 'La imagen principal debe estar en formato jpg, jpeg, png, webp o avif.',
            'main_image.max' => 'La imagen principal no puede superar los 5 MB.',
        ]);

        $webContent = $this->getWebContent($business);
        $services = $webContent->services ?? [];

        foreach ($services as $service) {
            if ((int) ($service['id'] ?? 0) !== (int) $serviceId) {
                continue;
            }

            if ((bool) ($service['softdeleted'] ?? false)) {
                return $this->error('No se encontró el servicio.', 404);
            }

            $basePath = ImagePathHelper::serviceBase($business->id, $serviceId);

            ImageStorageService::saveMainImage($basePath, $request->file('main_image'));

            return $this->success([
                'id' => (int) $serviceId,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
            ], 'Imagen principal del servicio actualizada exitosamente.');
        }

        return $this->error('No se encontró el servicio.', 404);
    }

    public function destroy(Business $business, int $serviceId)
    {
        $webContent = $this->getWebContent($business);
        $services = $webContent->services ?? [];

        foreach ($services as $key => $service) {
            if ((int) ($service['id'] ?? 0) !== (int) $serviceId) {
                continue;
            }

            $services[$key]['softdeleted'] = true;

            $webContent->services = $services;
            $webContent->save();

            return $this->success(null, 'Servicio eliminado correctamente.');
        }

        return $this->error('No se encontró el servicio.', 404);
    }

    public function restore(Business $business, int $serviceId)
    {
        $webContent = $this->getWebContent($business);
        $services = $webContent->services ?? [];

        foreach ($services as $key => $service) {
            if ((int) ($service['id'] ?? 0) !== (int) $serviceId) {
                continue;
            }

            $services[$key]['softdeleted'] = false;

            $webContent->services = $services;
            $webContent->save();

            return $this->success(null, 'Servicio restaurado correctamente.');
        }

        return $this->error('No se encontró el servicio.', 404);
    }

    private function getWebContent(Business $business): WebContent
    {
        $slug = 'business-' . $business->id . '-services';

        return WebContent::firstOrCreate(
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
                'services' => [],
                'promotions' => null,
                'contact_details' => null,
                'social_media' => null,
                'display_config' => null,
                'organizers' => null,
                'organization_id' => null,
                'pack_id' => null,
                'event_id' => null,
                'template_id' => null,
            ]
        );
    }

    private function formatService(Business $business, array $service): array
    {
        $serviceId = (int) $service['id'];

        return array_filter([
            'id' => $serviceId,
            'title' => $service['title'] ?? null,
            'description' => $service['description'] ?? null,
            'main_image_url' => ImageStorageService::getMainImageUrl(
                ImagePathHelper::serviceBase($business->id, $serviceId)
            ),
        ], fn ($value) => ! is_null($value) && $value !== '');
    }
}