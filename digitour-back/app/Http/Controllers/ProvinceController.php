<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProvinceRequest;
use App\Http\Requests\UpdateProvinceRequest;
use App\Models\Province;

class ProvinceController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Province list retrieved successfully.');
    }

    public function store(StoreProvinceRequest $request)
    {
        return $this->success(null, 'Province created successfully.', 201);
    }

    public function show(Province $province)
    {
        return $this->success($province, 'Province retrieved successfully.');
    }

    public function update(UpdateProvinceRequest $request, Province $province)
    {
        return $this->success($province, 'Province updated successfully.');
    }

    public function destroy(Province $province)
    {
        return $this->success(null, 'Province deleted successfully.');
    }
}
