<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Models\Tourist;
use App\Support\ColumnMap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\ZoneDashboardMetricHelper;
use Illuminate\Validation\Rule;

class UserController extends BaseApiController
{
    public function index()
    {
        $columns = ['id', 'name', 'phone', 'email', 'business_status'];

        $rows = User::query()
            ->with([
                'business.status:id,name',
            ])
            ->where('role_id', 2)
            ->where('softdeleted', false)
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'email' => $user->email,
                    'business_status' => $user->business?->status?->name ?? 'Sin estado',
                ];
            });

        return $this->success([
            'columns' => ColumnMap::translate('users', $columns),
            'rows'    => $rows,
        ], 'Listado de administradores de negocio cargado exitosamente.');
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

    public function showBusinessAdmin(User $user)
    {
        if ($user->role_id !== 2 || $user->softdeleted) {
            return $this->error('Administrador de negocio no encontrado.', 404);
        }

        $user->load([
            'business.status:id,name',
        ]);

        return $this->success([
            'id' => (int) $user->id,
            'role_id' => (int) $user->role_id,
            'business_id' => $user->business ? (int) $user->business->id : null,
            'status_id' => $user->business && $user->business->status_id !== null
                ? (int) $user->business->status_id
                : null,
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,

            'business' => $user->business ? [
                'id' => (int) $user->business->id,
                'status_id' => $user->business->status_id !== null
                    ? (int) $user->business->status_id
                    : null,
                'status_name' => $user->business->status?->name ?? 'Sin estado',
            ] : null,
        ], 'Administrador de negocio cargado exitosamente.');
    }

    public function updateBusinessAdmin(Request $request, User $user)
    {
        if ($user->role_id !== 2 || $user->softdeleted) {
            return $this->error('Administrador de negocio no encontrado.', 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => [
                'sometimes',
                'email',
                'max:255',
                Rule::unique('digitour_db.users', 'email')->ignore($user->id),
            ],
            'status_id' => [
                'sometimes',
                'integer',
                Rule::exists('digitour_db.statuses', 'id'),
            ],
        ]);

        DB::connection('digitour_db')->transaction(function () use ($validated, $user) {
            $userData = collect($validated)
                ->only(['name', 'phone', 'email'])
                ->toArray();

            if (! empty($userData)) {
                $user->update($userData);
            }

            if (array_key_exists('status_id', $validated)) {
                $business = $user->business;

                if (! $business) {
                    abort(422, 'El administrador no tiene un negocio asociado.');
                }

                $business->update([
                    'status_id' => $validated['status_id'],
                ]);
            }
        });

        $user->load([
            'business.status:id,name',
            'business.category:id,name',
        ]);

        return $this->success([
            'id' => $user->id,
            'role_id' => $user->role_id,
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,

            'business' => $user->business ? [
                'id' => $user->business->id,
                'organization_id' => $user->business->organization_id,
                'category_id' => $user->business->category_id,
                'category_name' => $user->business->category?->name,
                'status_id' => $user->business->status_id,
                'status_name' => $user->business->status?->name ?? 'Sin estado',
            ] : null,
        ], 'Administrador de negocio actualizado exitosamente.');
    }

    public function zoneDashboardMetrics()
    {
        return $this->success(
            ZoneDashboardMetricHelper::getMetrics(),
            'Métricas del dashboard cargadas exitosamente.'
        );
    }
}
