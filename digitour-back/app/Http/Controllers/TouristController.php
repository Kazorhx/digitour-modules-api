<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTouristRequest;
use App\Http\Requests\UpdateTouristRequest;
use App\Models\Tourist;
use Illuminate\Http\Request;
use App\Services\TouristPointMovementService;
use Illuminate\Support\Facades\DB;
use App\Models\Assignment;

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

    public function update(UpdateTouristRequest $request)
    {
        $tourist = $request->user();

        if (!$tourist instanceof Tourist) {
            return $this->error('No autorizado.', 401);
        }

        $tourist = DB::transaction(function () use ($request, $tourist) {
            $tourist->update($request->validated());

            $tourist->refresh();

            if ($this->touristProfileIsComplete($tourist)) {
                $assignmentTypeId = 3;

                $alreadyAssigned = Assignment::where('tourist_id', $tourist->id)
                    ->where('assignment_type_id', $assignmentTypeId)
                    ->exists();

                if (!$alreadyAssigned) {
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

    public function pointMovements(Request $request, TouristPointMovementService $service)
    {
        $tourist = $request->user();

        if (!$tourist instanceof Tourist) {
            return $this->error('No autorizado.', 401);
        }

        return $this->success(
            $service->getMovements($tourist),
            'Movimientos de puntos cargados exitosamente.'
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
