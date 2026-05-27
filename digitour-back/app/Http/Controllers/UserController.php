<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Models\Business;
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

    // Tabla de actividad de negocios
    // Eventos activos: no eliminados y con fecha de realización vigente.
    // Packs activos: no eliminados.
    // Promociones activas: no eliminadas y con stock disponible o ilimitadas.
    public function zoneBusinessActivityTable()
    {
        $columns = [
            'business_name',
            'active_events',
            'active_packs',
            'active_promotions',
        ];

        // Eventos activos:
        // Se consideran activos desde que existen y no están eliminados.
        // Dejan de contar cuando ya pasó 1 día completo después de su fecha de ejecución.
        $eventLimitDate = now('America/Santiago')
            ->subDay()
            ->startOfDay()
            ->format('Y-m-d H:i:s');

        $businesses = Business::query()
            ->with([
                'webContents' => function ($query) {
                    $query->select(
                        'id',
                        'business_id',
                        'title',
                        'promotions',
                        'slug'
                    );
                },
            ])
            ->withCount([
                'events as active_events' => function ($query) use ($eventLimitDate) {
                    $query
                        ->where('softdeleted', false)
                        ->where('event_datetime', '>=', $eventLimitDate);
                },
                'packs as active_packs' => function ($query) {
                    $query->where('softdeleted', false);
                },
            ])
            ->where('softdeleted', false)
            ->whereHas('responsibleUser', function ($query) {
                $query
                    ->where('role_id', 2)
                    ->where('softdeleted', false);
            })
            ->whereHas('status', function ($query) {
                $query->whereRaw('LOWER(name) = ?', ['activo']);
            })
            ->orderBy('id', 'desc')
            ->get();

        $rows = $businesses->map(function ($business) {
            $profile = $business->webContents
                ->firstWhere('slug', 'business-' . $business->id . '-public-profile');

            $promotionsContent = $business->webContents
                ->firstWhere('slug', 'business-' . $business->id . '-promotions');

            $promotions = $promotionsContent?->promotions ?? [];

            $activePromotions = collect($promotions)
                ->filter(function ($promotion) {
                    $isSoftdeleted = filter_var(
                        $promotion['softdeleted'] ?? false,
                        FILTER_VALIDATE_BOOLEAN
                    );

                    $isUnlimited = filter_var(
                        $promotion['is_unlimited'] ?? false,
                        FILTER_VALIDATE_BOOLEAN
                    );

                    $availablePromotions = (int) ($promotion['available_promotions'] ?? 0);

                    return ! $isSoftdeleted && (
                        $isUnlimited || $availablePromotions > 0
                    );
                })
                ->count();

            return [
                'business_name' => $profile?->title ?? 'Sin nombre',
                'active_events' => (int) $business->active_events,
                'active_packs' => (int) $business->active_packs,
                'active_promotions' => (int) $activePromotions,
            ];
        });

        return $this->success([
            'columns' => ColumnMap::translate('businesses', $columns),
            'rows' => $rows,
        ], 'Actividad de negocios cargada exitosamente.');
    }
}
