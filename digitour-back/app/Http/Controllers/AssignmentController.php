<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\User;
use App\Models\Tourist;
use App\Models\Business;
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

    public function assignConsumptionPoints(Request $request, User $user, Tourist $tourist)
    {
        $authUser = $request->user();

        if (! $authUser || $authUser->id !== $user->id) {
            return $this->error('El usuario enviado no coincide con el usuario autenticado.', 403);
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

        $business = Business::where('responsible_user_id', $user->id)
            ->where('softdeleted', false)
            ->first();

        if (! $business) {
            return $this->error('No se encontró un negocio asociado al usuario autenticado.', 404);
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
}
