<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Http\Requests\UpdateRegistrationRequest;
use App\Models\Registration;
use App\Models\Event;
use App\Models\Tourist;
use App\Models\Business;
use App\Models\WebContent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RegistrationController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Registration list retrieved successfully.');
    }

    public function store(StoreRegistrationRequest $request)
    {
        return $this->success(null, 'Registration created successfully.', 201);
    }

    public function show(Registration $registration)
    {
        return $this->success($registration, 'Registration retrieved successfully.');
    }

    public function update(UpdateRegistrationRequest $request, Registration $registration)
    {
        return $this->success($registration, 'Registration updated successfully.');
    }

    public function destroy(Registration $registration)
    {
        return $this->success(null, 'Registration deleted successfully.');
    }

    // Inscribe a un turista en un evento vigente.
    // Valida negocio, evento, turista y evita inscripciones duplicadas.
    public function registerTouristToEvent(Business $business, Event $event, Tourist $tourist)
    {
        if ((bool) $business->softdeleted === true) {
            return $this->error('Negocio no encontrado.', 404);
        }

        if ((bool) $event->softdeleted === true) {
            return $this->error('Evento no encontrado.', 404);
        }

        if ((bool) $tourist->softdeleted === true) {
            return $this->error('Turista no encontrado.', 404);
        }

        $businessIsOwner = (int) $event->business_id === (int) $business->id;

        $businessIsOrganizer = WebContent::query()
            ->where('softdeleted', false)
            ->where('event_id', $event->id)
            ->whereJsonContains('organizers', ['business_id' => (int) $business->id])
            ->exists();

        if (! $businessIsOwner && ! $businessIsOrganizer) {
            return $this->error('No se encontró el evento asociado a este negocio.', 404);
        }

        $eventDate = Carbon::parse(
            $event->getRawOriginal('event_datetime'),
            'America/Santiago'
        );

        $registrationLimit = $eventDate
            ->copy()
            ->endOfDay();

        if (now('America/Santiago')->gt($registrationLimit)) {
            return $this->error('No es posible inscribirse a un evento que ya finalizó.', 422);
        }

        try {
            $result = DB::transaction(function () use ($business, $event, $tourist) {
                $lockedEvent = Event::query()
                    ->where('id', $event->id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedEvent || (bool) $lockedEvent->softdeleted === true) {
                    return [
                        'success' => false,
                        'message' => 'Evento no encontrado.',
                        'code' => 404,
                    ];
                }

                $alreadyRegistered = Registration::query()
                    ->where('event_id', $lockedEvent->id)
                    ->where('tourist_id', $tourist->id)
                    ->where('softdeleted', false)
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyRegistered) {
                    return [
                        'success' => false,
                        'message' => 'El turista ya está inscrito en este evento.',
                        'code' => 422,
                    ];
                }

                if (! is_null($lockedEvent->capacity) && (int) $lockedEvent->capacity <= 0) {
                    return [
                        'success' => false,
                        'message' => 'El evento no tiene cupos disponibles.',
                        'code' => 422,
                    ];
                }

                $registration = Registration::create([
                    'date' => now('America/Santiago')->format('Y-m-d H:i:s'),
                    'attended' => false,
                    'business_id' => $business->id,
                    'event_id' => $lockedEvent->id,
                    'tourist_id' => $tourist->id,
                    'softdeleted' => false,
                ]);

                if (! is_null($lockedEvent->capacity)) {
                    $lockedEvent->decrement('capacity');
                    $lockedEvent->refresh();
                }

                return [
                    'success' => true,
                    'registration' => $registration,
                    'event' => $lockedEvent,
                ];
            });

            if (! $result['success']) {
                return $this->error($result['message'], $result['code']);
            }

            $registration = $result['registration'];
            $updatedEvent = $result['event'];

            return $this->success([
                'id' => (int) $registration->id,
                'date' => $registration->date
                    ? \Carbon\Carbon::parse($registration->date)->format('d/m/Y H:i:s')
                    : null,
                'attended' => (bool) $registration->attended,
                'business_id' => (int) $registration->business_id,
                'event_id' => (int) $registration->event_id,
                'tourist_id' => (int) $registration->tourist_id,
                'capacity' => is_null($updatedEvent->capacity) ? null : (int) $updatedEvent->capacity,
                'is_unlimited_capacity' => is_null($updatedEvent->capacity),
            ], 'Inscripción al evento realizada exitosamente.', 201);
        } catch (\Throwable $e) {
            return $this->error('No se pudo realizar la inscripción al evento.', 500);
        }
    }

    // Cancela la inscripción de un turista en un evento vigente.
    // Softdeletea la inscripción y libera un cupo si el evento tiene capacidad limitada.
    public function cancelEventRegistration(Event $event, Tourist $tourist)
    {
        if ((bool) $event->softdeleted === true) {
            return $this->error('Evento no encontrado.', 404);
        }

        if ((bool) $tourist->softdeleted === true) {
            return $this->error('Turista no encontrado.', 404);
        }

        $eventDate = Carbon::parse(
            $event->getRawOriginal('event_datetime'),
            'America/Santiago'
        );

        $registrationLimit = $eventDate
            ->copy()
            ->endOfDay();

        if (now('America/Santiago')->gt($registrationLimit)) {
            return $this->error('No es posible cancelar la inscripción de un evento que ya finalizó.', 422);
        }

        try {
            $result = DB::transaction(function () use ($event, $tourist) {
                $lockedEvent = Event::query()
                    ->where('id', $event->id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedEvent || (bool) $lockedEvent->softdeleted === true) {
                    return [
                        'success' => false,
                        'message' => 'Evento no encontrado.',
                        'code' => 404,
                    ];
                }

                $registration = Registration::query()
                    ->where('event_id', $lockedEvent->id)
                    ->where('tourist_id', $tourist->id)
                    ->where('softdeleted', false)
                    ->lockForUpdate()
                    ->first();

                if (! $registration) {
                    return [
                        'success' => false,
                        'message' => 'El turista no está inscrito en este evento.',
                        'code' => 404,
                    ];
                }

                if ((bool) $registration->attended === true) {
                    return [
                        'success' => false,
                        'message' => 'No es posible cancelar la inscripción de un evento al que ya asistió.',
                        'code' => 422,
                    ];
                }

                $registration->forceFill([
                    'softdeleted' => true,
                ])->save();

                if (! is_null($lockedEvent->capacity)) {
                    $lockedEvent->increment('capacity');
                    $lockedEvent->refresh();
                }

                return [
                    'success' => true,
                    'registration' => $registration,
                    'event' => $lockedEvent,
                ];
            });

            if (! $result['success']) {
                return $this->error($result['message'], $result['code']);
            }

            $registration = $result['registration'];
            $updatedEvent = $result['event'];

            return $this->success([
                'id' => (int) $registration->id,
                'date' => $registration->date
                    ? \Carbon\Carbon::parse($registration->date)->format('d/m/Y H:i:s')
                    : null,
                'attended' => (bool) $registration->attended,
                'event_id' => (int) $registration->event_id,
                'tourist_id' => (int) $registration->tourist_id,
                'capacity' => is_null($updatedEvent->capacity) ? null : (int) $updatedEvent->capacity,
                'is_unlimited_capacity' => is_null($updatedEvent->capacity),
            ], 'Inscripción al evento cancelada exitosamente.', 200);
        } catch (\Throwable $e) {
            return $this->error('No se pudo cancelar la inscripción al evento.', 500);
        }
    }
}
