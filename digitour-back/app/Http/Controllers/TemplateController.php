<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTemplateRequest;
use App\Http\Requests\UpdateTemplateRequest;
use App\Models\Template;

class TemplateController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Template list retrieved successfully.');
    }

    public function store(StoreTemplateRequest $request)
    {
        return $this->success(null, 'Template created successfully.', 201);
    }

    public function show(Template $template)
    {
        return $this->success($template, 'Template retrieved successfully.');
    }

    public function update(UpdateTemplateRequest $request, Template $template)
    {
        return $this->success($template, 'Template updated successfully.');
    }

    public function destroy(Template $template)
    {
        return $this->success(null, 'Template deleted successfully.');
    }
}
