<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTouristRequest;
use App\Http\Requests\UpdateTouristRequest;
use App\Models\Tourist;
use Illuminate\Http\Request;
use App\Services\TouristPointMovementService;

class TouristController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Tourist list retrieved successfully.');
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
        return $this->success($tourist, 'Tourist updated successfully.');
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
}
