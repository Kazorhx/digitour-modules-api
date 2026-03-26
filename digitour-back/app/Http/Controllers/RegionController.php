<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegionRequest;
use App\Http\Requests\UpdateRegionRequest;
use App\Models\Region;

class RegionController extends BaseApiController
{
    public function index()
    {
        $regions = Region::where('softdeleted', false)->get();

        return $this->success($regions, 'Regions retrieved successfully.');
    }

    public function store(StoreRegionRequest $request)
    {
        $region = Region::create([
            'name' => $request->name,
            'softdeleted' => false,
        ]);

        return $this->success($region, 'Region created successfully.', 201);
    }

    public function show(Region $region)
    {
        return $this->success($region, 'Region retrieved successfully.');
    }

    public function update(UpdateRegionRequest $request, Region $region)
    {
        $region->update([
            'name' => $request->name,
        ]);

        return $this->success($region, 'Region updated successfully.');
    }

    public function destroy(Region $region)
    {
        $region->update([
            'softdeleted' => true,
        ]);

        return $this->success($region, 'Region deleted successfully.');
    }
}