<?php

namespace App\Http\Controllers;

use App\Models\Tourist;
use App\Models\User;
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
            'user_type' => 'admin',
            'user' => $user,
        ], 'Inicio de sesión exitoso.');
    }

    public function loginTourist(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nickname' => ['required', 'string'],
            'phone' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $tourist = Tourist::where('nickname', $request->nickname)
            ->where('phone', $request->phone)
            ->first();

        if (! $tourist) {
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
    
}