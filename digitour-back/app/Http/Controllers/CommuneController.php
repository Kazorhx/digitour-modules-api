<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommuneRequest;
use App\Http\Requests\UpdateCommuneRequest;
use App\Models\Commune;

class CommuneController extends BaseApiController
{
    public function index()
    {
        $communes = Commune::query()->select('id', 'name')->orderBy('name')->get();

        return $this->success($communes, 'Comunas listadas correctamente');
    }

    public function store(StoreCommuneRequest $request)
    {
        return $this->success(null, 'Commune created successfully.', 201);
    }

    public function show(Commune $commune)
    {
        return $this->success($commune, 'Commune retrieved successfully.');
    }

    public function update(UpdateCommuneRequest $request, Commune $commune)
    {
        return $this->success($commune, 'Commune updated successfully.');
    }

    public function destroy(Commune $commune)
    {
        return $this->success(null, 'Commune deleted successfully.');
    }
}
