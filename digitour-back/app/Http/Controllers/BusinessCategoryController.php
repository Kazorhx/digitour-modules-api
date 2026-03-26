<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessCategoryRequest;
use App\Http\Requests\UpdateBusinessCategoryRequest;
use App\Models\BusinessCategory;

class BusinessCategoryController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'BusinessCategory list retrieved successfully.');
    }

    public function store(StoreBusinessCategoryRequest $request)
    {
        return $this->success(null, 'BusinessCategory created successfully.', 201);
    }

    public function show(BusinessCategory $businessCategory)
    {
        return $this->success($businessCategory, 'BusinessCategory retrieved successfully.');
    }

    public function update(UpdateBusinessCategoryRequest $request, BusinessCategory $businessCategory)
    {
        return $this->success($businessCategory, 'BusinessCategory updated successfully.');
    }

    public function destroy(BusinessCategory $businessCategory)
    {
        return $this->success(null, 'BusinessCategory deleted successfully.');
    }
}
