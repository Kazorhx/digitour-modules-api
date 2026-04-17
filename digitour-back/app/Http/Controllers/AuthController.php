<?php

namespace App\Http\Controllers;

use App\Models\Tourist;
use App\Models\User;
use App\Models\Role;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Http\Requests\SendBusinessAdminLinkRequest;
use App\Http\Requests\CompleteBusinessAdminRegistrationRequest;
use App\Services\PHPMailerService;
use App\Services\RegistrationTokenService;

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

    public function sendBusinessAdminRegistrationLink(
        SendBusinessAdminLinkRequest $request,
        PHPMailerService $mailer,
        RegistrationTokenService $tokens
    ) {
        $token = $tokens->generate($request->email);

        $link = "https://digitour.cl/registro-admin-negocio?token={$token}";

        $body = "
            <h2>Registro de administrador de negocio</h2>
            <p>Has sido invitado a crear tu cuenta en Digitour.</p>
            <p>Haz clic en el siguiente enlace para completar tu registro:</p>
            <p><a href='{$link}'>Completar registro</a></p>
            <p>Este enlace expira en 2 horas.</p>
        ";

        $sent = $mailer->send(
            $request->email,
            'Completa tu registro en Digitour',
            $body
        );

        if (!$sent) {
            return $this->error('No se pudo enviar el correo.', 500);
        }

        return $this->success(
            null,
            'Correo de registro enviado correctamente.'
        );
    }

    public function completeBusinessAdminRegistration(
        CompleteBusinessAdminRegistrationRequest $request,
        RegistrationTokenService $tokens
    ) {
        $email = $tokens->getEmailByToken($request->token);

        if (! $email) {
            return $this->error('El enlace es inválido o ha expirado.', 422);
        }

        if (User::where('email', $email)->exists()) {
            $tokens->delete($request->token);

            return $this->error('El correo ya está registrado.', 422);
        }

        $businessAdminRole = Role::where('name', 'business_admin')->first();

        if (! $businessAdminRole) {
            return $this->error('No se encontró el rol administrador de negocio.', 500);
        }

        DB::beginTransaction();

        try {
            $user = User::create([
                'role_id' => $businessAdminRole->id,
                'name' => $request->name,
                'email' => $email,
                'password' => Hash::make($request->password),
            ]);

            $business = Business::create([
                'organization_id' => 1,
                'responsible_user_id' => $user->id,
                'category_id' => null,
                'status_id' => 1,
            ]);

            DB::commit();

            $tokens->delete($request->token);

            return $this->success(
                [
                    'user' => $user,
                    'business' => $business,
                ],
                'Administrador de negocio registrado exitosamente.',
                201
            );
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->error('No se pudo completar el registro del administrador de negocio.', 500);
        }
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