<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTouristRequest;
use App\Http\Requests\UpdateTouristRequest;
use App\Models\Tourist;
use App\Models\Assignment;
use App\Models\Registration;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\TouristPointMovementService;
use App\Services\ImageStorageService;
use App\Support\ImagePathHelper;

class TouristController extends BaseApiController
{
    public function index()
    {
        $tourists = Tourist::query()
            ->where('softdeleted', false)
            ->orderByDesc('created_at')
            ->get();

        return $this->success(
            $tourists,
            'Listado de turistas');
    }

    public function store(StoreTouristRequest $request)
    {
        return $this->success(null, 'Tourist created successfully.', 201);
    }

    public function show(Tourist $tourist)
    {
        return $this->success($tourist, 'Tourist retrieved successfully.');
    }

    public function update(UpdateTouristRequest $request, Tourist $tourist)
    {
        $validated = $request->validated();

        $tourist = DB::transaction(function () use ($validated, $tourist) {
            $tourist->update($validated);

            $tourist->refresh();

            if ($this->touristProfileIsComplete($tourist)) {
                $assignmentTypeId = 3;

                $alreadyAssigned = Assignment::where('tourist_id', $tourist->id)
                    ->where('assignment_type_id', $assignmentTypeId)
                    ->exists();

                if (! $alreadyAssigned) {
                    $points = (int) config('points.profile_completed');

                    $tourist->increment('points', $points);

                    Assignment::create([
                        'business_id' => null,
                        'tourist_id' => $tourist->id,
                        'referrer_tourist_id' => null,
                        'assignment_type_id' => $assignmentTypeId,
                        'points' => $points,
                    ]);
                }
            }

            return $tourist->refresh();
        });

        return $this->success(
            $tourist,
            'Perfil actualizado exitosamente.'
        );
    }

    public function destroy(Tourist $tourist)
    {
        return $this->success(null, 'Tourist deleted successfully.');
    }

    public function pointMovements(Tourist $tourist, TouristPointMovementService $service) 
    {
        return $this->success(
            $service->getMovements($tourist),
            'Movimientos de puntos cargados exitosamente.'
        );
    }

    // Muestra solo eventos no eliminados y con fecha vigente.
    // Si el evento ya pasó, no se muestra aunque siga existiendo en BD.
    public function registeredEventCards(Tourist $tourist)
    {
        if ($tourist->softdeleted) {
            return $this->error('Turista no encontrado.', 404);
        }

        $registrations = Registration::query()
            ->with([
                'event.webContents:id,event_id,title,header,text_1,text_2,text_3,slug',
            ])
            ->where('tourist_id', $tourist->id)
            ->whereHas('event', function ($query) {
                $query->where('softdeleted', false)
                    ->where('event_datetime', '>=', now('America/Santiago')->format('Y-m-d H:i:s'));
            })
            ->orderByDesc('id')
            ->get();

        $events = $registrations->map(function ($registration) {
            $event = $registration->event;

            if (! $event) {
                return null;
            }

            $content = $event->webContents->first();
            $basePath = ImagePathHelper::eventBase($event->business_id, $event->id);

            return [
                'id' => (int) $event->id,
                'business_id' => (int) $event->business_id,
                'title' => $content?->title ?? $event->name,
                'description' => $content?->text_1 ?? $content?->header,
                'event_datetime' => $event->event_datetime,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
            ];
        })->filter()->values();

        return $this->success(
            $events,
            'Eventos inscritos cargados exitosamente.'
        );
    }

    public function searchByCode(Tourist $tourist)
    {
        if ($tourist->softdeleted) {
            return $this->error('No se encontró un turista con ese código.', 404);
        }

        return $this->success([
            'id' => (int) $tourist->id,
            'nickname' => $tourist->nickname,
            'email' => $tourist->email,
            'phone' => $tourist->phone,
            'code' => $tourist->code,
            'points' => (int) $tourist->points,
        ], 'Turista encontrado exitosamente.');
    }

    // Muestra eventos donde el turista está inscrito dentro de un negocio específico.
    // Pensado para la interfaz de lectura QR / asignación de puntos por asistencia.
    public function businessRegisteredEventCards(Business $business, Tourist $tourist)
    {
        if ((bool) $business->softdeleted === true) {
            return $this->error('Negocio no encontrado.', 404);
        }

        if ((bool) $tourist->softdeleted === true) {
            return $this->error('Turista no encontrado.', 404);
        }

        $activeThreshold = now('America/Santiago')
            ->subDay()
            ->startOfDay()
            ->format('Y-m-d H:i:s');

        $registrations = Registration::query()
            ->with([
                'event.webContents:id,business_id,event_id,title,header,text_1,text_2,text_3,slug',
            ])
            ->where('business_id', $business->id)
            ->where('tourist_id', $tourist->id)
            ->where('softdeleted', false)
            ->where('attended', false)
            ->whereHas('event', function ($query) use ($business, $activeThreshold) {
                $query->where('business_id', $business->id)
                    ->where('softdeleted', false)
                    ->where('event_datetime', '>=', $activeThreshold);
            })
            ->orderByDesc('id')
            ->get();

        $events = $registrations->map(function ($registration) {
            $event = $registration->event;

            if (! $event) {
                return null;
            }

            $content = $event->webContents->first();
            $basePath = ImagePathHelper::eventBase($event->business_id, $event->id);

            return [
                'registration_id' => (int) $registration->id,
                'business_id' => (int) $event->business_id,
                'event_id' => (int) $event->id,
                'title' => $content?->title ?? $event->name,
                'description' => $content?->text_1 ?? $content?->header,
                'event_datetime' => $event->event_datetime,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
                'attended' => (bool) $registration->attended,
            ];
        })->filter()->values();

        return $this->success(
            $events,
            'Eventos inscritos del turista cargados exitosamente.'
        );
    }

    //Determina si el perfil del turista está completamente llenado
    //Se utiliza para validar si corresponde asignar puntos por completar perfil
    private function touristProfileIsComplete(Tourist $tourist): bool
    {
        return filled($tourist->nickname)
            && filled($tourist->phone)
            && filled($tourist->email)
            && filled($tourist->commune)
            && filled($tourist->birth_year)
            && filled($tourist->gender);
    }
}
