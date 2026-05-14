<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessCategoryRequest;
use App\Http\Requests\UpdateBusinessCategoryRequest;
use App\Models\BusinessCategory;

class BusinessCategoryController extends BaseApiController
{
    public function index()
    {
        $categories = BusinessCategory::query()
            ->select('id', 'name')
            ->where('softdeleted', false)
            ->orderBy('id', 'asc')
            ->get();

        return $this->success(
            $categories,
            'Categorías de negocio cargadas exitosamente.'
        );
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
