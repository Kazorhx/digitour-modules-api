<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePackRequest;
use App\Http\Requests\UpdatePackRequest;
use App\Models\Pack;

class PackController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Pack list retrieved successfully.');
    }

    public function store(StorePackRequest $request)
    {
        return $this->success(null, 'Pack created successfully.', 201);
    }

    public function show(Pack $pack)
    {
        return $this->success($pack, 'Pack retrieved successfully.');
    }

    public function update(UpdatePackRequest $request, Pack $pack)
    {
        return $this->success($pack, 'Pack updated successfully.');
    }

    public function destroy(Pack $pack)
    {
        return $this->success(null, 'Pack deleted successfully.');
    }
}
