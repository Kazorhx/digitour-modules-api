<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessRequest;
use App\Http\Requests\UpdateBusinessRequest;
use App\Models\Business;

class BusinessController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Business list retrieved successfully.');
    }

    public function store(StoreBusinessRequest $request)
    {
        return $this->success(null, 'Business created successfully.', 201);
    }

    public function show(Business $business)
    {
        return $this->success($business, 'Business retrieved successfully.');
    }

    public function update(UpdateBusinessRequest $request, Business $business)
    {
        return $this->success($business, 'Business updated successfully.');
    }

    public function destroy(Business $business)
    {
        return $this->success(null, 'Business deleted successfully.');
    }
}
