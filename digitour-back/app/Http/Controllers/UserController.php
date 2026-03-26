<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;

class UserController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'User list retrieved successfully.');
    }

    public function store(StoreUserRequest $request)
    {
        return $this->success(null, 'User created successfully.', 201);
    }

    public function show(User $user)
    {
        return $this->success($user, 'User retrieved successfully.');
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        return $this->success($user, 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        return $this->success(null, 'User deleted successfully.');
    }
}
