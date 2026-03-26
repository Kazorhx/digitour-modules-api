<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTemplateTypeRequest;
use App\Http\Requests\UpdateTemplateTypeRequest;
use App\Models\TemplateType;

class TemplateTypeController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'TemplateType list retrieved successfully.');
    }

    public function store(StoreTemplateTypeRequest $request)
    {
        return $this->success(null, 'TemplateType created successfully.', 201);
    }

    public function show(TemplateType $templateType)
    {
        return $this->success($templateType, 'TemplateType retrieved successfully.');
    }

    public function update(UpdateTemplateTypeRequest $request, TemplateType $templateType)
    {
        return $this->success($templateType, 'TemplateType updated successfully.');
    }

    public function destroy(TemplateType $templateType)
    {
        return $this->success(null, 'TemplateType deleted successfully.');
    }
}
