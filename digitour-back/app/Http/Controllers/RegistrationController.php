<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Http\Requests\UpdateRegistrationRequest;
use App\Models\Registration;
use App\Models\Event;
use App\Models\Tourist;
use App\Models\Business;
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

        if ((int) $event->business_id !== (int) $business->id) {
            return $this->error('No se encontró el evento asociado a este negocio.', 404);
        }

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
            ->addDay()
            ->endOfDay();

        if (now('America/Santiago')->gt($registrationLimit)) {
            return $this->error('No es posible inscribirse a un evento que ya finalizó.', 422);
        }

        $alreadyRegistered = Registration::query()
            ->where('business_id', $business->id)
            ->where('event_id', $event->id)
            ->where('tourist_id', $tourist->id)
            ->where('softdeleted', false)
            ->exists();

        if ($alreadyRegistered) {
            return $this->error('El turista ya está inscrito en este evento.', 422);
        }

        $registration = DB::transaction(function () use ($business, $event, $tourist) {
            return Registration::create([
                'date' => now('America/Santiago')->format('Y-m-d H:i:s'),
                'attended' => false,
                'business_id' => $business->id,
                'event_id' => $event->id,
                'tourist_id' => $tourist->id,
                'softdeleted' => false,
            ]);
        });

        return $this->success([
            'id' => (int) $registration->id,
            'date' => $registration->date
                ? \Carbon\Carbon::parse($registration->date)->format('d/m/Y H:i:s')
                : null,
            'attended' => (bool) $registration->attended,
            'business_id' => (int) $registration->business_id,
            'event_id' => (int) $registration->event_id,
            'tourist_id' => (int) $registration->tourist_id,
        ], 'Inscripción al evento realizada exitosamente.', 201);
    }
}
