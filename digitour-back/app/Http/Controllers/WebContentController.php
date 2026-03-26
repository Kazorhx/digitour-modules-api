<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWebContentRequest;
use App\Http\Requests\UpdateWebContentRequest;
use App\Models\WebContent;

class WebContentController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'WebContent list retrieved successfully.');
    }

    public function store(StoreWebContentRequest $request)
    {
        return $this->success(null, 'WebContent created successfully.', 201);
    }

    public function show(WebContent $webContent)
    {
        return $this->success($webContent, 'WebContent retrieved successfully.');
    }

    public function update(UpdateWebContentRequest $request, WebContent $webContent)
    {
        return $this->success($webContent, 'WebContent updated successfully.');
    }

    public function destroy(WebContent $webContent)
    {
        return $this->success(null, 'WebContent deleted successfully.');
    }
}
