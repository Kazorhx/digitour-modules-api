<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Business;
use App\Models\Event;
use App\Models\User;
use App\Models\WebContent;
use App\Services\ImageStorageService;
use App\Support\ImagePathHelper;
use App\Support\ColumnMap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class EventController extends BaseApiController
{
    public function index(Business $business)
    {
        // 1. Validar que el negocio esté activo
        if ((bool) $business->softdeleted) {
            return $this->error('Negocio no encontrado o inactivo.', 404);
        }

        $today = Carbon::now('America/Santiago')->startOfDay();

        // 2. Traer solo eventos activos (Propios + Co-organizados)
        $eventIds = Event::query()
            ->where('softdeleted', false)
            ->where('business_id', $business->id)
            ->pluck('id')
            ->merge(
                WebContent::query()
                    ->where('softdeleted', false)
                    ->whereNotNull('event_id')
                    ->whereJsonContains('organizers', ['business_id' => (int) $business->id])
                    ->pluck('event_id')
            )
            ->filter()
            ->unique()
            ->values();

        if ($eventIds->isEmpty()) {
            return $this->success([], 'Listado de eventos.');
        }

        $events = Event::query()
            ->select('id', 'business_id', 'name', 'event_datetime', 'reward_points', 'capacity')
            ->whereIn('id', $eventIds)
            ->where('softdeleted', false)
            ->where('event_datetime', '>=', $today)
            ->orderBy('event_datetime', 'asc')
            ->get();

        $webContents = WebContent::query()
            ->select('id', 'business_id', 'event_id', 'title', 'text_1')
            ->where('softdeleted', false)
            ->whereIn('event_id', $events->pluck('id'))
            ->get()
            ->keyBy('event_id');

        $rows = $events->map(function ($event) use ($webContents) {
            $webContent = $webContents->get($event->id);

            return [
                'id' => (int) $event->id,
                'business_id' => (int) $event->business_id,
                'title' => $webContent?->title ?? $event->name,
                'text_1' => $webContent?->text_1,
                'main_image_url' => ImageStorageService::getMainImageUrl(
                    ImagePathHelper::eventBase((int) $event->business_id, (int) $event->id)
                ),
                'event_datetime' => $event->event_datetime,
                'reward_points' => (int) $event->reward_points,
                'capacity' => is_null($event->capacity) ? null : (int) $event->capacity,
                'is_unlimited_capacity' => is_null($event->capacity),
            ];
        })->values();

        return $this->success($rows, 'Listado de eventos.');
    }

    public function store(StoreEventRequest $request, Business $business)
    {
        $validated = $request->validated();

        DB::beginTransaction();

        try {
            $event = Event::create([
                'business_id' => $business->id,
                'name' => $validated['title'],
                'event_datetime' => $validated['event_datetime'],
                'reward_points' => $validated['reward_points'],
                'capacity' => $validated['capacity'] ?? null,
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
                'event_id' => $event->id,
                'title' => $validated['title'],
                'header' => $validated['header'] ?? null,
                'text_1' => $validated['text_1'] ?? null,
                'text_2' => $validated['text_2'] ?? null,
                'text_3' => $validated['text_3'] ?? null,
                'slug' => Str::slug($request->input('slug') ?: $validated['title']),
                'organizers' => $organizers->toArray(),
            ]);

            $basePath = ImagePathHelper::eventBase($business->id, $event->id);

            ImageStorageService::saveMainImage(
                $basePath,
                $request->file('main_image')
            );

            DB::commit();

            return $this->success([
                'id' => (int) $event->id,
                'business_id' => (int) $event->business_id,
                'title' => $webContent->title,
                'header' => $webContent->header,
                'text_1' => $webContent->text_1,
                'text_2' => $webContent->text_2,
                'text_3' => $webContent->text_3,
                'slug' => $webContent->slug,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
                'event_datetime' => $event->event_datetime,
                'reward_points' => (int) $event->reward_points,
                'capacity' => is_null($event->capacity) ? null : (int) $event->capacity,
                'is_unlimited_capacity' => is_null($event->capacity),
                'organizers' => $this->formatOrganizers(
                    $webContent->organizers ?? [],
                    $webContent->organization_id ?? $business->organization_id
                ),
                'softdeleted' => (bool) $event->softdeleted,
            ], 'Evento creado exitosamente.', 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->error('No se ha podido crear el evento.', 500);
        }
    }

    public function show(Business $business, Event $event)
    {
        if ((int) $event->business_id !== (int) $business->id) {
            return $this->error('No se encontró el evento asociado a este empresario.', 404);
        }

        if ((bool) $event->softdeleted === true) {
            return $this->error('No se encontró el evento asociado a este empresario.', 404);
        }

        $webContent = WebContent::query()
            ->where('business_id', $business->id)
            ->where('event_id', $event->id)
            ->first();

        return $this->success([
            'id' => (int) $event->id,
            'business_id' => (int) $event->business_id,
            'title' => $webContent?->title ?? $event->name,
            'header' => $webContent?->header,
            'text_1' => $webContent?->text_1,
            'text_2' => $webContent?->text_2,
            'text_3' => $webContent?->text_3,
            'slug' => $webContent?->slug,
            'main_image_url' => ImageStorageService::getMainImageUrl(
                ImagePathHelper::eventBase((int) $event->business_id, (int) $event->id)
            ),
            'event_datetime' => $event->event_datetime,
            'reward_points' => (int) $event->reward_points,
            'capacity' => is_null($event->capacity) ? null : (int) $event->capacity,
            'is_unlimited_capacity' => is_null($event->capacity),
            'organizers' => $this->formatOrganizers(
                $webContent?->organizers ?? [],
                $webContent?->organization_id ?? $business->organization_id
            ),
            'softdeleted' => (bool) $event->softdeleted,
        ], 'Evento cargado exitosamente.');
    }

    public function update(UpdateEventRequest $request, Business $business, Event $event)
    {
        // 1. Validar Soft Delete del negocio y del evento
        if ((bool) $business->softdeleted || (bool) $event->softdeleted) {
            return $this->error('No se encontró el evento asociado a este empresario.', 404);
        }

        // 2. Verificar pertenencia: ¿Es dueño O es co-organizador registrado en WebContent?
        $isOwner = (int) $event->business_id === (int) $business->id;

        $existingWebContent = WebContent::query()
            ->where('softdeleted', false)
            ->where('event_id', $event->id)
            ->first();

        $isOrganizer = $existingWebContent && collect($existingWebContent->organizers ?? [])
            ->contains(fn ($org) => (int) ($org['business_id'] ?? 0) === (int) $business->id);

        if (! $isOwner && ! $isOrganizer) {
            return $this->error('No se encontró el evento asociado a este empresario.', 404);
        }

        $validated = $request->validated();

        DB::beginTransaction();

        try {
            // 3. Modificaciones de la tabla 'events': Exclusivas del DUEÑO
            if ($isOwner) {
                $eventData = [];

                if (array_key_exists('title', $validated)) {
                    $eventData['name'] = $validated['title'];
                }

                if (array_key_exists('event_datetime', $validated)) {
                    $eventData['event_datetime'] = $validated['event_datetime'];
                }

                if (array_key_exists('reward_points', $validated)) {
                    $eventData['reward_points'] = $validated['reward_points'];
                }

                if (array_key_exists('capacity', $validated)) {
                    $eventData['capacity'] = $validated['capacity'];
                }

                if (! empty($eventData)) {
                    $event->fill($eventData);

                    if ($event->isDirty()) {
                        $event->save();
                    }
                }
            }

            // 4. Obtener o instanciar el WebContent (asociado siempre al dueño original del evento)
            $webContent = $existingWebContent ?? new WebContent([
                'business_id' => $event->business_id,
                'event_id' => $event->id,
            ]);

            // 5. Contenido público: Actualizable por DUEÑO y CO-ORGANIZADORES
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
                    ?? $event->name;

                $webContent->slug = Str::slug($slugSource);
            }

            // 6. Gestión de co-organizadores: Exclusiva del DUEÑO
            if ($isOwner && array_key_exists('organizers', $validated)) {
                $mainOrganizer = collect([
                    [
                        'business_id' => (int) $event->business_id,
                        'role' => 'main_organizer',
                        'role_label' => 'Organizador principal',
                    ],
                ]);

                $collaborators = collect($validated['organizers'] ?? [])
                    ->filter(fn ($org) => (int) ($org['business_id'] ?? 0) !== (int) $event->business_id)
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
                'id' => (int) $event->id,
                'business_id' => (int) $event->business_id,
                'title' => $webContent->title,
                'header' => $webContent->header,
                'text_1' => $webContent->text_1,
                'text_2' => $webContent->text_2,
                'text_3' => $webContent->text_3,
                'slug' => $webContent->slug,
                'main_image_url' => ImageStorageService::getMainImageUrl(
                    ImagePathHelper::eventBase((int) $event->business_id, (int) $event->id)
                ),
                'event_datetime' => $event->event_datetime,
                'reward_points' => (int) $event->reward_points,
                'capacity' => is_null($event->capacity) ? null : (int) $event->capacity,
                'is_unlimited_capacity' => is_null($event->capacity),
                'organizers' => $this->formatOrganizers(
                    $webContent->organizers ?? [],
                    $webContent->organization_id ?? $business->organization_id
                ),
                'softdeleted' => (bool) $event->softdeleted,
            ], 'Evento actualizado exitosamente.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->error('No se ha podido actualizar el evento.', 500);
        }
    }

    public function updateMainImage(Request $request, Business $business, Event $event)
    {
        // 1. Validar Soft Delete del negocio y del evento
        if ((bool) $business->softdeleted || (bool) $event->softdeleted) {
            return $this->error('No se encontró el evento asociado a este empresario.', 404);
        }

        // 2. Verificar pertenencia: ¿Es dueño O es co-organizador en WebContent?
        $isOwner = (int) $event->business_id === (int) $business->id;

        $isOrganizer = WebContent::query()
            ->where('softdeleted', false)
            ->where('event_id', $event->id)
            ->whereJsonContains('organizers', ['business_id' => (int) $business->id])
            ->exists();

        if (! $isOwner && ! $isOrganizer) {
            return $this->error('No se encontró el evento asociado a este empresario.', 404);
        }

        // 3. Validar archivo de imagen
        $request->validate([
            'main_image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp,avif', 'max:5120'],
        ], [
            'main_image.required' => 'La imagen principal del evento es obligatoria.',
            'main_image.image' => 'El archivo debe ser una imagen válida.',
            'main_image.mimes' => 'La imagen principal debe estar en formato jpg, jpeg, png, webp o avif.',
            'main_image.max' => 'La imagen principal no puede superar los 5 MB.',
        ]);

        try {
            // Usar SIEMPRE el business_id del dueño del evento para mantener la carpeta unificada
            $basePath = ImagePathHelper::eventBase((int) $event->business_id, (int) $event->id);

            ImageStorageService::saveMainImage($basePath, $request->file('main_image'));

            return $this->success([
                'id' => (int) $event->id,
                'business_id' => (int) $event->business_id,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
            ], 'Imagen del evento actualizada correctamente.');
        } catch (\Throwable $e) {
            return $this->error('No se ha podido actualizar la imagen del evento.', 500);
        }
    }

    public function destroy(Business $business, Event $event)
    {
        if ((int) $event->business_id !== (int) $business->id) {
            return $this->error('No se encontró el evento asociado a este empresario.', 404);
        }

        $event->softdeleted = true;
        $event->save();

        return $this->success(null, 'Evento eliminado correctamente.');
    }

    public function restore(Business $business, Event $event)
    {
        if ((int) $event->business_id !== (int) $business->id) {
            return $this->error('No se encontró el evento asociado a este empresario.', 404);
        }

        $event->softdeleted = false;
        $event->save();

        return $this->success(null, 'Evento restaurado correctamente.');
    }

    public function registeredTourists(Business $business, Event $event)
    {
        // 1. Validar Soft Delete del negocio y del evento
        if ((bool) $business->softdeleted || (bool) $event->softdeleted) {
            return $this->error('Evento no encontrado para este negocio.', 404);
        }

        // 2. Validar pertenencia: ¿Es dueño O es co-organizador vía WebContent?
        $businessIsOwner = (int) $event->business_id === (int) $business->id;
        $businessIsOrganizer = WebContent::query()
            ->where('softdeleted', false)
            ->where('event_id', $event->id)
            ->whereJsonContains('organizers', ['business_id' => (int) $business->id])
            ->exists();

        if (! $businessIsOwner && ! $businessIsOrganizer) {
            return $this->error('Evento no encontrado para este negocio.', 404);
        }

        $columns = [
            'tourist_name',
            'tourist_email',
            'tourist_phone',
            'tourist_code',
        ];

        $rows = $event->registrations()
            ->where('softdeleted', false)
            ->whereHas('tourist', function ($query) {
                $query->where('softdeleted', false);
            })
            ->with(['tourist' => function ($query) {
                $query->select('id', 'nickname', 'email', 'phone', 'code')
                    ->where('softdeleted', false);
            }])
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($registration) {
                return [
                    'tourist_name' => $registration->tourist?->nickname ?? 'Sin nombre',
                    'tourist_email' => $registration->tourist?->email,
                    'tourist_phone' => $registration->tourist?->phone,
                    'tourist_code' => $registration->tourist?->code,
                ];
            });

        return $this->success([
            'columns' => ColumnMap::translate('event_registrations', $columns),
            'rows' => $rows,
        ], 'Inscritos del evento cargados exitosamente.');
    }

    public function availableEventsForRegistration(Business $business)
    {
        // Validar estado del negocio
        if ((bool) $business->softdeleted) {
            return $this->error('Negocio no encontrado o inactivo.', 404);
        }

        // Regla: Eventos activos hasta el final del día de su realización.
        // Para listar eventos disponibles hoy o a futuro, event_datetime debe ser mayor o igual al inicio del día de hoy.
        $todayStart = now('America/Santiago')->startOfDay();

        $eventIds = Event::query()
            ->where('softdeleted', false)
            ->where('business_id', $business->id)
            ->pluck('id')
            ->merge(
                WebContent::query()
                    ->where('softdeleted', false)
                    ->whereNotNull('event_id')
                    ->whereJsonContains('organizers', ['business_id' => (int) $business->id])
                    ->pluck('event_id')
            )
            ->filter()
            ->unique()
            ->values();

        if ($eventIds->isEmpty()) {
            return $this->success(
                [],
                'Eventos disponibles para inscripción cargados exitosamente.'
            );
        }

        $events = Event::query()
            ->whereIn('id', $eventIds)
            ->where('softdeleted', false)
            ->where('event_datetime', '>=', $todayStart)
            ->where(function ($query) {
                $query->whereNull('capacity')
                    ->orWhere('capacity', '>', 0);
            })
            ->orderBy('event_datetime', 'asc')
            ->get();

        $webContents = WebContent::query()
            ->where('softdeleted', false)
            ->whereIn('event_id', $events->pluck('id'))
            ->get()
            ->keyBy('event_id');

        $rows = $events->map(function ($event) use ($business, $webContents) {
            $webContent = $webContents->get($event->id);

            return $this->formatEventForRegistration($business, $event, $webContent);
        })->values();

        return $this->success(
            $rows,
            'Eventos disponibles para inscripción cargados exitosamente.'
        );
    }

    // MÉTODO PRIVADO QUE ENRIQUECE LA RESPUESTA DE LOS ORGANIZADORES EN BASE A LO QUE HAY EN DB
    private function formatOrganizers(array $organizers, ?int $organizationId = null): array
    {
        if (empty($organizers)) {
            return [];
        }

        $businessIds = collect($organizers)
            ->pluck('business_id')
            ->filter()
            ->unique()
            ->values();

        if ($businessIds->isEmpty()) {
            return [];
        }

        $businessesQuery = Business::query()
            ->where('softdeleted', false)
            ->with([
                'category',
                'webContents' => function ($query) {
                    $query->select(
                        'id',
                        'business_id',
                        'title',
                        'slug'
                    )->where('softdeleted', false);
                },
            ])
            ->whereIn('id', $businessIds);

        if ($organizationId) {
            $businessesQuery->where('organization_id', $organizationId);
        }

        $businesses = $businessesQuery
            ->get()
            ->keyBy('id');

        return collect($organizers)
            ->map(function ($organizer) use ($businesses) {
                $businessId = (int) ($organizer['business_id'] ?? 0);

                $business = $businesses->get($businessId);

                // Si el negocio organizador no existe o fue softdeleted, se descarta o maneja nulo
                if (! $business) {
                    return null;
                }

                $profile = $business->webContents
                    ?->firstWhere('slug', 'business-' . $businessId . '-public-profile');

                return [
                    'business_id' => $businessId,
                    'role' => $organizer['role'] ?? null,
                    'role_label' => $organizer['role_label'] ?? null,
                    'business_name' => $profile?->title,
                    'category_id' => $business->category_id !== null
                        ? (int) $business->category_id
                        : null,
                    'category_name' => $business->category?->name,
                    'header_image_url' => ImageStorageService::getMainImageUrl(
                        ImagePathHelper::businessHeader($businessId)
                    ),
                ];
            })
            ->filter()
            ->values()
            ->toArray();
    }

    private function formatEventForRegistration(
        Business $business,
        Event $event,
        ?WebContent $webContent = null
    ): array {
        return [
            'id' => (int) $event->id,
            'business_id' => (int) $event->business_id,
            'title' => $webContent?->title ?? $event->name,
            'header' => $webContent?->header,
            'text_1' => $webContent?->text_1,
            'text_2' => $webContent?->text_2,
            'text_3' => $webContent?->text_3,
            'slug' => $webContent?->slug,
            'main_image_url' => ImageStorageService::getMainImageUrl(
                ImagePathHelper::eventBase((int) $event->business_id, (int) $event->id)
            ),
            'event_datetime' => $event->event_datetime,
            'reward_points' => (int) $event->reward_points,
            'capacity' => is_null($event->capacity) ? null : (int) $event->capacity,
            'is_unlimited_capacity' => is_null($event->capacity),
        ];
    }
}