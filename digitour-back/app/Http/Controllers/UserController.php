<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Support\ColumnMap;

class UserController extends BaseApiController
{
    public function index()
    {
        $columns = ['id', 'name', 'phone', 'email'];

        $rows = User::query()
            ->select($columns)
            ->where('role_id', 2)
            ->where('softdeleted', false)
            ->orderBy('id', 'desc')
            ->get();

        return $this->success([
            'columns' => ColumnMap::translate('users', $columns),
            'rows'    => $rows,
        ], 'Listado de administradores de negocio');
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
        $data = $request->validated();

        $user->update($data);

        return $this->success($user, 'Usuario actualizado correctamente.');
    }

    public function destroy(User $user)
    {
        return $this->success(null, 'User deleted successfully.');
    }
}
