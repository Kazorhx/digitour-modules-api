<?php

namespace App\Http\Controllers;

use App\Models\Tourist;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends BaseApiController
{

    public function loginAdmin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->error('Credenciales inválidas.', 401);
        }

        $user->tokens()->delete();

        $token = $user->createToken('admin-token')->plainTextToken;

        return $this->success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'user_type' => $user->role->name,
            'user' => $user,
        ], 'Inicio de sesión exitoso.');
    }

    public function loginTourist(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        if (! $request->phone && ! $request->email) {
            return $this->error('Debe ingresar un correo o un teléfono.', 422);
        }

        $tourist = Tourist::query()
            ->when($request->email, function ($query) use ($request) {
                $query->where('email', $request->email);
            })
            ->when($request->phone && ! $request->email, function ($query) use ($request) {
                $query->where('phone', $request->phone);
            })
            ->first();

        if (! $tourist || ! Hash::check($request->password, $tourist->password)) {
            return $this->error('Credenciales inválidas.', 401);
        }

        $tourist->tokens()->delete();

        $token = $tourist->createToken('tourist-token')->plainTextToken;

        return $this->success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'user_type' => 'tourist',
            'user' => $tourist,
        ], 'Inicio de sesión exitoso.');
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if (! $user || ! $user->currentAccessToken()) {
            return $this->error('No hay una sesión activa.', 401);
        }

        $user->currentAccessToken()->delete();

        return $this->success(null, 'Sesión cerrada correctamente.');
    }

    public function me(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return $this->error('No autenticado.', 401);
        }

        $userType = $user instanceof User ? 'admin' : 'tourist';

        return $this->success([
            'user_type' => $userType,
            'user' => $user,
        ], 'Usuario autenticado.');
    }

        public function registerAdmin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:255', 'unique:digitour_db.users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $businessAdminRole = Role::where('name', 'business_admin')->first();

        if (! $businessAdminRole) {
            return $this->error('No se encontró el rol administrador de negocio', 500);
        }

        $user = User::create([
            'role_id' => $businessAdminRole->id,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $user->tokens()->delete();

        $token = $user->createToken('admin-token')->plainTextToken;

        return $this->success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'user_type' => 'business_admin',                                                
            'user' => $user,
        ], 'Administrador de negocio registrado exitosamente.', 201);
    }

    public function registerTourist(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nickname' => ['required', 'string', 'max:255', 'unique:digitour_db.tourists,nickname'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:255', 'unique:digitour_db.tourists,phone'],
            'email' => ['nullable', 'email', 'max:255', 'unique:digitour_db.tourists,email'],
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        if (! $request->phone && ! $request->email) {
            return $this->error('Debe ingresar un correo o un teléfono.', 422);
        }

        // Generar código único de 4 caracteres (A-Z, 0-9)
        do {
            $code = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 4));
        } while (Tourist::where('code', $code)->exists());

        $tourist = Tourist::create([
            'nickname' => $request->nickname,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'email' => $request->email,
            'code' => $code,
            'points' => 0,
        ]);

        $tourist->tokens()->delete();

        $token = $tourist->createToken('tourist-token')->plainTextToken;

        return $this->success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'user_type' => 'tourist',
            'user' => $tourist,
        ], 'Turista registrado exitosamente.', 201);
    }
}