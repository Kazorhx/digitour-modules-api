<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Http\Requests\UpdateRegistrationRequest;
use App\Models\Registration;
use App\Models\Event;
use App\Models\Tourist;
use Illuminate\Support\Carbon;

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
    // Evita inscripciones duplicadas y eventos eliminados o vencidos.
    public function registerTouristToEvent(Tourist $tourist, Event $event)
    {
        if ($tourist->softdeleted) {
            return $this->error('Turista no encontrado.', 404);
        }

        if ($event->softdeleted) {
            return $this->error('Evento no encontrado.', 404);
        }

        $eventDate = Carbon::parse($event->getRawOriginal('event_datetime'), 'America/Santiago');

        if ($eventDate->lt(now('America/Santiago'))) {
            return $this->error('No es posible inscribirse a un evento que ya finalizó.', 422);
        }

        $alreadyRegistered = Registration::query()
            ->where('tourist_id', $tourist->id)
            ->where('event_id', $event->id)
            ->where('softdeleted', false)
            ->exists();

        if ($alreadyRegistered) {
            return $this->error('El turista ya está inscrito en este evento.', 422);
        }

        $registration = Registration::create([
            'date' => now('America/Santiago')->format('Y-m-d H:i:s'),
            'attended' => false,
            'event_id' => $event->id,
            'tourist_id' => $tourist->id,
        ]);

        return $this->success([
            'id' => (int) $registration->id,
            'date' => $registration->date,
            'attended' => (bool) $registration->attended,
            'event_id' => (int) $registration->event_id,
            'tourist_id' => (int) $registration->tourist_id,
        ], 'Inscripción al evento realizada exitosamente.', 201);
    }
}
