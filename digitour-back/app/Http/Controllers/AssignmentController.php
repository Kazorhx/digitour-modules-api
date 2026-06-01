<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\User;
use App\Models\Tourist;
use App\Models\Business;
use App\Models\Event;
use App\Models\Registration;
use App\Support\ColumnMap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Requests\UpdateAssignmentRequest;

class AssignmentController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Assignment list retrieved successfully.');
    }

    public function store(StoreAssignmentRequest $request)
    {
        return $this->success(null, 'Assignment created successfully.', 201);
    }

    public function show(Assignment $assignment)
    {
        return $this->success($assignment, 'Assignment retrieved successfully.');
    }

    public function update(UpdateAssignmentRequest $request, Assignment $assignment)
    {
        return $this->success($assignment, 'Assignment updated successfully.');
    }

    public function destroy(Assignment $assignment)
    {
        return $this->success(null, 'Assignment deleted successfully.');
    }

    public function assignConsumptionPoints(Request $request, Business $business, Tourist $tourist)
    {
        if ((bool) $business->softdeleted === true) {
            return $this->error('No se encontró el negocio.', 404);
        }

        $validator = Validator::make($request->all(), [
            'source_amount' => ['required', 'integer', 'min:1'],
        ], [
            'source_amount.required' => 'El monto consumido es obligatorio.',
            'source_amount.integer' => 'El monto consumido debe ser un número entero.',
            'source_amount.min' => 'El monto consumido debe ser mayor a 0.',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $assignment = DB::transaction(function () use ($request, $tourist, $business) {
            $purchaseRate = (int) config('points.purchase_rate', 1000);

            $points = (int) ceil($request->source_amount / $purchaseRate);

            $tourist->increment('points', $points);

            return Assignment::create([
                'points' => $points,
                'source_amount' => $request->source_amount,
                'business_id' => $business->id,
                'tourist_id' => $tourist->id,
                'referrer_tourist_id' => null,
                'assignment_type_id' => 2,
            ]);
        });

        return $this->success(
            $assignment->load(['business', 'tourist', 'assignmentType']),
            'Puntos por consumo asignados exitosamente.',
            201
        );
    }

    // Muestra solo movimientos positivos de puntos para trazabilidad.
    // Si no existe negocio asociado, se muestra como Sistema Digitour.
    public function zonePointAssignmentsTable()
    {
        $columns = [
            'business_name',
            'movement_type',
            'tourist_name',
            'points',
        ];

        $assignments = Assignment::query()
            ->with([
                'business.webContents' => function ($query) {
                    $query->select(
                        'id',
                        'business_id',
                        'title',
                        'slug'
                    );
                },
                'assignmentType:id,name',
                'tourist:id,nickname,email',
            ])
            ->where('softdeleted', false)
            ->where('points', '>', 0)
            ->orderBy('id', 'desc')
            ->get();

        $rows = $assignments->map(function ($assignment) {
            $business = $assignment->business;

            $profile = $business?->webContents
                ?->firstWhere('slug', 'business-' . $business->id . '-public-profile');

            return [
                'business_name' => $profile?->title ?? 'Sistema Digitour',
                'movement_type' => $assignment->assignmentType?->name ?? 'Sin tipo',
                'tourist_name' => $assignment->tourist?->nickname
                    ?? $assignment->tourist?->email
                    ?? 'Sin turista',
                'points' => (int) $assignment->points,
            ];
        });

        return $this->success([
            'columns' => ColumnMap::translate('assignments', $columns),
            'rows' => $rows,
        ], 'Asignaciones de puntos cargadas exitosamente.');
    }

    // Asigna puntos por asistencia a evento.
    // Requiere que el turista esté inscrito en el evento.
    // Evita duplicar puntos si la asistencia ya fue registrada.
    public function assignEventAttendancePoints(Business $business, Event $event, Tourist $tourist)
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

        if ((int) $event->reward_points <= 0) {
            return $this->error('Este evento no tiene puntos configurados para asistencia.', 422);
        }

        try {
            $result = DB::transaction(function () use ($business, $event, $tourist) {
                $registration = Registration::query()
                    ->where('business_id', $business->id)
                    ->where('event_id', $event->id)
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
                        'message' => 'La asistencia de este turista ya fue registrada.',
                        'code' => 422,
                    ];
                }

                $points = (int) $event->reward_points;

                $registration->update([
                    'attended' => true,
                ]);

                $tourist->increment('points', $points);

                $assignment = Assignment::create([
                    'points' => $points,
                    'source_amount' => null,
                    'business_id' => $business->id,
                    'tourist_id' => $tourist->id,
                    'referrer_tourist_id' => null,
                    'assignment_type_id' => 4,
                ]);

                return [
                    'success' => true,
                    'registration' => $registration->fresh(),
                    'assignment' => $assignment,
                    'tourist' => $tourist->fresh(),
                    'points' => $points,
                ];
            });

            if (! $result['success']) {
                return $this->error($result['message'], $result['code']);
            }

            return $this->success([
                'registration_id' => (int) $result['registration']->id,
                'business_id' => (int) $business->id,
                'event_id' => (int) $event->id,
                'tourist_id' => (int) $tourist->id,
                'attended' => (bool) $result['registration']->attended,
                'points_assigned' => (int) $result['points'],
                'tourist_current_points' => (int) $result['tourist']->points,
                'assignment_id' => (int) $result['assignment']->id,
            ], 'Puntos por asistencia a evento asignados exitosamente.', 201);
        } catch (\Throwable $e) {
            return $this->error('No se pudieron asignar los puntos por asistencia al evento.', 500);
        }
    }

    // Asigna puntos por referido enviado.
    // El turista recibido es quien recibe los puntos porque su código/QR fue presentado.
    public function assignReferralSentPoints(Business $business, Tourist $tourist)
    {
        if ((bool) $business->softdeleted === true) {
            return $this->error('Negocio no encontrado.', 404);
        }

        if ((bool) $tourist->softdeleted === true) {
            return $this->error('Turista no encontrado.', 404);
        }

        $points = (int) config('points.referral_sent', 20);

        if ($points <= 0) {
            return $this->error('No hay puntos configurados para referido enviado.', 422);
        }

        try {
            $result = DB::transaction(function () use ($business, $tourist, $points) {
                $tourist->increment('points', $points);

                $assignment = Assignment::create([
                    'points' => $points,
                    'source_amount' => null,
                    'business_id' => $business->id,
                    'tourist_id' => $tourist->id,
                    'referrer_tourist_id' => null,
                    'assignment_type_id' => 1,
                ]);

                return [
                    'assignment' => $assignment,
                    'tourist' => $tourist->fresh(),
                ];
            });

            return $this->success([
                'business_id' => (int) $business->id,
                'tourist_id' => (int) $tourist->id,
                'points_assigned' => $points,
                'tourist_current_points' => (int) $result['tourist']->points,
                'assignment_id' => (int) $result['assignment']->id,
            ], 'Puntos por referido enviado asignados exitosamente.', 201);
        } catch (\Throwable $e) {
            return $this->error('No se pudieron asignar los puntos por referido enviado.', 500);
        }
    }
}
