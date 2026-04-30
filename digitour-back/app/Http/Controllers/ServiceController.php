<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\WebContent;
use App\Services\ImageStorageService;
use App\Support\ImagePathHelper;
use Illuminate\Http\Request;

class ServiceController extends BaseApiController
{
    private function getWebContent(Business $business): WebContent
    {
        return WebContent::firstOrCreate([
            'business_id' => $business->id,
            'event_id' => null,
            'pack_id' => null,
            'slug' => "business-{$business->id}-services",
        ], [
            'services' => [],
        ]);
    }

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
            'title' => 'required|string|max:255',
            'header' => 'nullable|string|max:255',
            'text_1' => 'nullable|string',
            'main_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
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
            'header' => $request->input('header'),
            'text_1' => $request->input('text_1'),
            'softdeleted' => false,
        ];

        $services[] = $newService;

        $webContent->services = $services;
        $webContent->save();

        $basePath = ImagePathHelper::serviceBase($business->id, $serviceId);

        ImageStorageService::saveMainImage($basePath, $request->file('main_image'));

        return $this->success([
            'id' => $serviceId,
            'title' => $newService['title'],
            'header' => $newService['header'],
            'text_1' => $newService['text_1'],
            'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
        ], 'Servicio creado exitosamente.', 201);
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
            'header' => 'sometimes|nullable|string|max:255',
            'text_1' => 'sometimes|nullable|string',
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

            if ($request->has('header')) {
                $services[$key]['header'] = $request->input('header');
            }

            if ($request->has('text_1')) {
                $services[$key]['text_1'] = $request->input('text_1');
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
            'main_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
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

            $basePath = ImagePathHelper::serviceBase($business->id, (int) $serviceId);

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

    private function formatService(Business $business, array $service): array
    {
        $serviceId = (int) $service['id'];

        $data = [
            'id' => $serviceId,
            'title' => $service['title'] ?? null,
            'header' => $service['header'] ?? null,
            'text_1' => $service['text_1'] ?? null,
            'main_image_url' => ImageStorageService::getMainImageUrl(
                ImagePathHelper::serviceBase($business->id, $serviceId)
            ),
        ];

        return array_filter($data, fn ($value) => ! is_null($value) && $value !== '');
    }
}