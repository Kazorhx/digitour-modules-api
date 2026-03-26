<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Role;

class RoleController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Role list retrieved successfully.');
    }

    public function store(StoreRoleRequest $request)
    {
        return $this->success(null, 'Role created successfully.', 201);
    }

    public function show(Role $role)
    {
        return $this->success($role, 'Role retrieved successfully.');
    }

    public function update(UpdateRoleRequest $request, Role $role)
    {
        return $this->success($role, 'Role updated successfully.');
    }

    public function destroy(Role $role)
    {
        return $this->success(null, 'Role deleted successfully.');
    }
}
