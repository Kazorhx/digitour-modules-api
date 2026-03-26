<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommuneRequest;
use App\Http\Requests\UpdateCommuneRequest;
use App\Models\Commune;

class CommuneController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Commune list retrieved successfully.');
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
