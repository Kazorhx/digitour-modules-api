<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganizationRequest;
use App\Http\Requests\UpdateOrganizationRequest;
use App\Models\Organization;

class OrganizationController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Organization list retrieved successfully.');
    }

    public function store(StoreOrganizationRequest $request)
    {
        return $this->success(null, 'Organization created successfully.', 201);
    }

    public function show(Organization $organization)
    {
        return $this->success($organization, 'Organization retrieved successfully.');
    }

    public function update(UpdateOrganizationRequest $request, Organization $organization)
    {
        return $this->success($organization, 'Organization updated successfully.');
    }

    public function destroy(Organization $organization)
    {
        return $this->success(null, 'Organization deleted successfully.');
    }
}
