<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePackRequest;
use App\Http\Requests\UpdatePackRequest;
use App\Models\Business;
use App\Models\Pack;
use App\Models\WebContent;
use App\Services\ImageStorageService;
use App\Support\ImagePathHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PackController extends BaseApiController
{
    public function index(Business $business)
    {
        // 1. Validar que el negocio consultado esté activo
        if ((bool) $business->softdeleted) {
            return $this->error('Negocio no encontrado o inactivo.', 404);
        }

        // 2. IDs de packs propios (excluyendo borrados)
        $ownPackIds = Pack::query()
            ->where('business_id', $business->id)
            ->where('softdeleted', false)
            ->pluck('id');

        // 3. IDs de packs en colaboración con contenidos activos
        $collaborativePackIds = WebContent::query()
            ->where('softdeleted', false)
            ->whereNotNull('pack_id')
            ->whereJsonContains('organizers', ['business_id' => (int) $business->id])
            ->pluck('pack_id');

        // 4. Fusionar IDs sin duplicados
        $packIds = $ownPackIds
            ->merge($collaborativePackIds)
            ->filter()
            ->unique()
            ->values();

        if ($packIds->isEmpty()) {
            return $this->success([], 'Listado de packs cargado exitosamente.');
        }

        // 5. Obtener packs activos
        $packs = Pack::query()
            ->select(['id', 'business_id', 'name'])
            ->whereIn('id', $packIds)
            ->where('softdeleted', false)
            ->orderBy('id', 'desc')
            ->get();

        // 6. Obtener WebContents activos de esos packs
        $webContents = WebContent::query()
            ->select(['pack_id', 'title', 'text_1'])
            ->where('softdeleted', false)
            ->whereIn('pack_id', $packs->pluck('id'))
            ->get()
            ->keyBy('pack_id');

        // 7. Formatear la colección final
        $rows = $packs->map(function ($pack) use ($webContents) {
            $webContent = $webContents->get($pack->id);

            return [
                'id' => (int) $pack->id,
                'business_id' => (int) $pack->business_id,
                'title' => $webContent?->title ?? $pack->name,
                'text_1' => $webContent?->text_1,
                'main_image_url' => ImageStorageService::getMainImageUrl(
                    ImagePathHelper::packBase((int) $pack->business_id, (int) $pack->id)
                ),
            ];
        })->values();

        return $this->success($rows, 'Listado de packs cargado exitosamente.');
    }

    public function store(StorePackRequest $request, Business $business)
    {
        $validated = $request->validated();

        DB::beginTransaction();

        try {
            $pack = Pack::create([
                'business_id' => $business->id,
                'name' => $validated['title'],
                'softdeleted' => false,
            ]);

            $organizers = collect([
                [
                    'business_id' => (int) $business->id,
                    'role' => 'main_organizer',
                    'role_label' => 'Organizador principal',
                ],
            ]);

            if (! empty($validated['organizers'])) {
                $collaborators = collect($validated['organizers'])
                    ->filter(function ($organizer) use ($business) {
                        return (int) ($organizer['business_id'] ?? 0) !== (int) $business->id;
                    })
                    ->map(function ($organizer) {
                        return [
                            'business_id' => (int) $organizer['business_id'],
                            'role' => 'collaborator',
                            'role_label' => $organizer['role_label'] ?? 'Colaborador',
                        ];
                    });

                $organizers = $organizers
                    ->merge($collaborators)
                    ->unique('business_id')
                    ->values();
            }

            $webContent = WebContent::create([
                'business_id' => $business->id,
                'pack_id' => $pack->id,
                'title' => $validated['title'],
                'header' => $validated['header'] ?? null,
                'text_1' => $validated['text_1'] ?? null,
                'text_2' => $validated['text_2'] ?? null,
                'text_3' => $validated['text_3'] ?? null,
                'slug' => Str::slug($request->input('slug') ?: $validated['title']),
                'organizers' => $organizers->toArray(),
            ]);

            $basePath = ImagePathHelper::packBase($business->id, $pack->id);

            ImageStorageService::saveMainImage(
                $basePath,
                $request->file('main_image')
            );

            DB::commit();

            return $this->success([
                'id' => $pack->id,
                'business_id' => (int) $pack->business_id,
                'title' => $webContent->title,
                'header' => $webContent->header,
                'text_1' => $webContent->text_1,
                'text_2' => $webContent->text_2,
                'text_3' => $webContent->text_3,
                'slug' => $webContent->slug,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
                'organizers' => $this->formatOrganizers(
                    $webContent->organizers ?? [],
                    $webContent->organization_id ?? $business->organization_id
                ),
                'softdeleted' => (bool) $pack->softdeleted,
            ], 'Pack creado exitosamente.', 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->error('No se pudo crear el pack.', 500);
        }
    }

    public function show(Business $business, Pack $pack)
    {
        if ((int) $pack->business_id !== (int) $business->id) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        if ((bool) $pack->softdeleted === true) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        $webContent = WebContent::query()
            ->where('business_id', $business->id)
            ->where('pack_id', $pack->id)
            ->first();

        return $this->success([
            'id' => $pack->id,
            'business_id' => (int) $pack->business_id,
            'title' => $webContent?->title ?? $pack->name,
            'header' => $webContent?->header,
            'text_1' => $webContent?->text_1,
            'text_2' => $webContent?->text_2,
            'text_3' => $webContent?->text_3,
            'slug' => $webContent?->slug,
            'main_image_url' => ImageStorageService::getMainImageUrl(
                ImagePathHelper::packBase($business->id, $pack->id)
            ),
            'organizers' => $this->formatOrganizers(
                $webContent?->organizers ?? [],
                $webContent?->organization_id ?? $business->organization_id
            ),
            'softdeleted' => (bool) $pack->softdeleted,
        ], 'Pack cargado exitosamente.');
    }

    public function update(UpdatePackRequest $request, Business $business, Pack $pack)
    {
        // 1. Validar Soft Delete del negocio y del pack
        if ((bool) $business->softdeleted || (bool) $pack->softdeleted) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        // 2. Verificar pertenencia: ¿Es dueño O es co-organizador registrado en WebContent?
        $isOwner = (int) $pack->business_id === (int) $business->id;
        
        $existingWebContent = WebContent::query()
            ->where('softdeleted', false)
            ->where('pack_id', $pack->id)
            ->first();

        $isOrganizer = $existingWebContent && collect($existingWebContent->organizers ?? [])
            ->contains(fn ($org) => (int) ($org['business_id'] ?? 0) === (int) $business->id);

        if (! $isOwner && ! $isOrganizer) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        $validated = $request->validated();

        DB::beginTransaction();

        try {
            // Solo el DUEÑO puede modificar el nombre base de la tabla 'packs'
            if ($isOwner && isset($validated['title'])) {
                $pack->name = $validated['title'];
                if ($pack->isDirty()) {
                    $pack->save();
                }
            }

            // Obtener o instanciar el WebContent
            $webContent = $existingWebContent ?? new WebContent([
                'business_id' => $pack->business_id, // Siempre pertenece al dueño del pack
                'pack_id' => $pack->id,
            ]);

            $webContent->fill(collect($validated)
                ->only([
                    'title',
                    'header',
                    'text_1',
                    'text_2',
                    'text_3',
                ])
                ->toArray()
            );

            if (array_key_exists('slug', $validated) || array_key_exists('title', $validated)) {
                $slugSource = $validated['slug']
                    ?? $validated['title']
                    ?? $webContent->title
                    ?? $pack->name;

                $webContent->slug = Str::slug($slugSource);
            }

            // Solo el DUEÑO puede reasignar o modificar la lista de co-organizadores
            if ($isOwner && array_key_exists('organizers', $validated)) {
                $mainOrganizer = collect([
                    [
                        'business_id' => (int) $pack->business_id,
                        'role' => 'main_organizer',
                        'role_label' => 'Organizador principal',
                    ],
                ]);

                $collaborators = collect($validated['organizers'] ?? [])
                    ->filter(fn ($org) => (int) ($org['business_id'] ?? 0) !== (int) $pack->business_id)
                    ->map(fn ($org) => [
                        'business_id' => (int) $org['business_id'],
                        'role' => 'collaborator',
                        'role_label' => $org['role_label'] ?? 'Colaborador',
                    ]);

                $webContent->organizers = $mainOrganizer
                    ->merge($collaborators)
                    ->unique('business_id')
                    ->values()
                    ->toArray();
            }

            $webContent->save();

            DB::commit();

            return $this->success([
                'id' => (int) $pack->id,
                'business_id' => (int) $pack->business_id,
                'title' => $webContent->title,
                'header' => $webContent->header,
                'text_1' => $webContent->text_1,
                'text_2' => $webContent->text_2,
                'text_3' => $webContent->text_3,
                'slug' => $webContent->slug,
                'main_image_url' => ImageStorageService::getMainImageUrl(
                    ImagePathHelper::packBase((int) $pack->business_id, (int) $pack->id)
                ),
                'organizers' => $this->formatOrganizers(
                    $webContent->organizers ?? [],
                    $webContent->organization_id ?? $business->organization_id
                ),
                'softdeleted' => (bool) $pack->softdeleted,
            ], 'Pack actualizado exitosamente.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->error('No se pudo actualizar el pack.', 500);
        }
    }

    public function updateMainImage(Request $request, Business $business, Pack $pack)
    {
        // 1. Validar Soft Delete del negocio y del pack
        if ((bool) $business->softdeleted || (bool) $pack->softdeleted) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        // 2. Verificar pertenencia: ¿Es dueño O es co-organizador en WebContent?
        $isOwner = (int) $pack->business_id === (int) $business->id;

        $isOrganizer = WebContent::query()
            ->where('softdeleted', false)
            ->where('pack_id', $pack->id)
            ->whereJsonContains('organizers', ['business_id' => (int) $business->id])
            ->exists();

        if (! $isOwner && ! $isOrganizer) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        // 3. Validar archivo de imagen
        $request->validate([
            'main_image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp,avif', 'max:5120'],
        ], [
            'main_image.required' => 'La imagen principal del pack es obligatoria.',
            'main_image.image' => 'El archivo debe ser una imagen válida.',
            'main_image.mimes' => 'La imagen principal debe estar en formato jpg, jpeg, png, webp o avif.',
            'main_image.max' => 'La imagen principal no puede superar los 5 MB.',
        ]);

        try {
            // Usar SIEMPRE el business_id del dueño del pack para mantener la ruta de archivos correcta
            $basePath = ImagePathHelper::packBase((int) $pack->business_id, (int) $pack->id);

            ImageStorageService::saveMainImage($basePath, $request->file('main_image'));

            return $this->success([
                'id' => (int) $pack->id,
                'business_id' => (int) $pack->business_id,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
            ], 'Imagen principal del pack actualizada exitosamente.');
        } catch (\Throwable $e) {
            return $this->error('No se pudo actualizar la imagen principal del pack.', 500);
        }
    }

    public function destroy(Business $business, Pack $pack)
    {
        if ((int) $pack->business_id !== (int) $business->id) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        $pack->softdeleted = true;
        $pack->save();

        return $this->success(null, 'Pack eliminado correctamente.');
    }

    public function restore(Business $business, Pack $pack)
    {
        if ((int) $pack->business_id !== (int) $business->id) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        $pack->softdeleted = false;
        $pack->save();

        return $this->success(null, 'Pack restaurado correctamente.');
    }

    // MÉTODO QUE ENRIQUECE A LOS COLABORADORES AL DEVOLVER SU DATA
    private function formatOrganizers(array $organizers, ?int $organizationId = null): array
    {
        if (empty($organizers)) {
            return [];
        }

        $businessIds = collect($organizers)
            ->pluck('business_id')
            ->filter()
            ->map(fn ($businessId) => (int) $businessId)
            ->unique()
            ->values();

        if ($businessIds->isEmpty()) {
            return [];
        }

        $businesses = Business::query()
            ->with([
                'category',
                'webContents' => function ($query) {
                    $query->select(
                        'id',
                        'business_id',
                        'title',
                        'slug'
                    )
                    ->whereRaw("slug LIKE ?", ['business-%-public-profile']);
                },
            ])
            ->whereIn('id', $businessIds)
            ->when($organizationId, function ($query) use ($organizationId) {
                $query->where('organization_id', $organizationId);
            })
            ->get()
            ->keyBy('id');

        return collect($organizers)
            ->map(function ($organizer) use ($businesses) {
                $businessId = (int) ($organizer['business_id'] ?? 0);

                if (! $businessId) {
                    return null;
                }

                $business = $businesses->get($businessId);

                if (! $business) {
                    return null;
                }

                $profile = $business->webContents
                    ->firstWhere('slug', 'business-' . $businessId . '-public-profile');

                return [
                    'business_id' => $businessId,
                    'role' => $organizer['role'] ?? null,
                    'role_label' => $organizer['role_label'] ?? null,
                    'business_name' => $profile?->title,
                    'category_id' => $business?->category_id !== null
                        ? (int) $business->category_id
                        : null,
                    'category_name' => $business?->category?->name,
                    'header_image_url' => ImageStorageService::getMainImageUrl(
                        ImagePathHelper::businessHeader($businessId)
                    ),
                ];
            })
            ->filter()
            ->values()
            ->toArray();
    }
}