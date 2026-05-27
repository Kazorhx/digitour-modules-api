<?php

namespace App\Http\Controllers;

use App\Models\Tourist;
use App\Models\User;
use App\Models\Role;
use App\Models\Business;
use App\Models\WebContent;
use App\Models\Commune;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Support\ImagePathHelper;
use App\Http\Requests\SendBusinessAdminLinkRequest;
use App\Http\Requests\CompleteBusinessAdminRegistrationRequest;
use App\Http\Requests\RegisterTouristRequest;
use App\Services\PHPMailerService;
use App\Services\RegistrationTokenService;
use App\Services\PasswordResetTokenService;
use App\Services\ImageStorageService;

class AuthController extends BaseApiController
{

    public function loginAdmin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico debe tener un formato válido.',
            'password.required' => 'La contraseña es obligatoria.',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $user = User::with([
                'role',
                'business.status',
            ])
            ->where('email', $request->email)
            ->where('softdeleted', false)
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->error('Credenciales inválidas.', 401);
        }

        $businessStatusValidation = $this->validateBusinessAdminStatus($user);

        if ($businessStatusValidation) {
            return $businessStatusValidation;
        }

        $user->tokens()
            ->where('created_at', '<=', now()->subDay())
            ->delete();

        $token = $user->createToken('admin-token')->plainTextToken;

        return $this->success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 36000,
            'user_type' => $user->role?->name,
            'user' => $user,
        ], 'Inicio de sesión exitoso.');
    }

    public function loginTourist(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email.email' => 'El correo electrónico debe tener un formato válido.',
            'password.required' => 'La contraseña es obligatoria.',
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

        $tourist->tokens()
            ->where('created_at', '<=', now()->subDay())
            ->delete();

        $token = $tourist->createToken('tourist-token')->plainTextToken;

        return $this->success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 36000,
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

    public function meUser(User $user)
    {
        if (! $user) {
            return $this->error('Administrador no encontrado.', 404);
        }

        return $this->success([
            'user_type' => 'user',
            'user' => $user->load('role'),
        ], 'Administrador obtenido exitosamente.');
    }

    public function meTourist(Tourist $tourist)
    {
        $tourist->commune = Commune::select('id', 'name')
            ->find($tourist->commune_id);

        unset($tourist->commune_id);

        return $this->success([
            'user_type' => 'tourist',
            'user' => $tourist,
        ], 'Turista obtenido exitosamente.');
    }

    public function sendBusinessAdminRegistrationLink(
        SendBusinessAdminLinkRequest $request,
        PHPMailerService $mailer,
        RegistrationTokenService $tokens
    ) {
        $zoneAdmin = $request->user();

        if (! $zoneAdmin) {
            return $this->error('No autenticado.', 401);
        }

        $organization = Organization::query()
            ->where('responsible_user_id', $zoneAdmin->id)
            ->where('softdeleted', false)
            ->first();

        if (! $organization) {
            return $this->error('No se encontró una organización asociada al administrador de zona.', 422);
        }

        $token = $tokens->generate(
            $request->email,
            $organization->id
        );

        $frontendUrl = rtrim(config('app.frontend_url'), '/');

        $link = "{$frontendUrl}/registro-admin-negocio?token=" . urlencode($token);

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

        if (! $sent) {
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
        $payload = $tokens->getPayloadByToken($request->token);

        if (! $payload) {
            return $this->error('El enlace es inválido o ha expirado.', 422);
        }

        $email = $payload['email'];
        $organizationId = (int) $payload['organization_id'];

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
                'role_id'  => $businessAdminRole->id,
                'name'     => $request->name,
                'email'    => $email,
                'password' => Hash::make($request->password),
            ]);

            $business = Business::create([
                'organization_id'     => $organizationId,
                'responsible_user_id' => $user->id,
                'category_id'         => null,
                'status_id'           => 1,
            ]);

            WebContent::create([
                'organization_id' => $business->organization_id,
                'business_id'     => $business->id,
                'title'           => $request->name,
                'header'          => null,
                'text_1'          => null,
                'text_2'          => null,
                'text_3'          => null,
                'contact_details' => null,
                'social_media'    => null,
                'slug'            => 'business-' . $business->id . '-public-profile',
            ]);

            $directories = [
                ImagePathHelper::businessHeader($business->id),
                ImagePathHelper::businessGallery($business->id),
                ImagePathHelper::businessEvents($business->id),
                ImagePathHelper::businessPacks($business->id),
                ImagePathHelper::businessPromotions($business->id),
                ImagePathHelper::businessServices($business->id),
            ];

            foreach ($directories as $directory) {
                ImageStorageService::ensureDirectoryExists($directory);
            }

            DB::commit();

            $tokens->delete($request->token);

            return $this->success(
                [
                    'user'     => $user,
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

    public function registerTourist(RegisterTouristRequest $request)
    {
        $characters = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $code = '';

            for ($i = 0; $i < 4; $i++) {
                $code .= $characters[random_int(0, strlen($characters) - 1)];
            }
        } while (Tourist::where('code', $code)->exists());

        $tourist = Tourist::create([
            'nickname' => $request->nickname,
            'password' => Hash::make($request->password),
            'phone' => null,
            'email' => $request->email,
            'code' => $code,
            'points' => 0,
        ]);

        $token = $tourist->createToken('tourist-token')->plainTextToken;

        return $this->success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 36000,
            'user_type' => 'tourist',
            'user' => $tourist,
        ], 'Turista registrado exitosamente.', 201);
    }

    public function sendUserResetPasswordLink(
        Request $request,
        PHPMailerService $mailer,
        PasswordResetTokenService $tokens
    ) {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico debe tener un formato válido.',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user) {
            return $this->error('No existe un usuario con ese correo.', 404);
        }

        $token = $tokens->generateUserToken($request->email);

        $frontendUrl = rtrim(config('app.frontend_url'), '/');

        $link = "{$frontendUrl}/cambio-contrasena-admin?token=" . urlencode($token);

        $body = "
            <h2>Actualización de contraseña</h2>
            <p>Haz clic en el siguiente enlace para actualizar tu contraseña:</p>
            <p><a href='{$link}'>Actualizar contraseña</a></p>
            <p>Este enlace expira en 2 horas.</p>
        ";

        $sent = $mailer->send(
            $request->email,
            'Actualiza tu contraseña en Digitour',
            $body
        );

        if (! $sent) {
            return $this->error('No se pudo enviar el correo.', 500);
        }

        return $this->success(
            null,
            'Correo enviado correctamente.'
        );
    }

    public function resetUserPassword(
        Request $request,
        PasswordResetTokenService $tokens
    ) {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'token.required' => 'El token de recuperación es obligatorio.',
            'password.required' => 'La nueva contraseña es obligatoria.',
            'password.min' => 'La nueva contraseña debe tener al menos 6 caracteres.',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $email = $tokens->getUserEmailByToken($request->token);

        if (! $email) {
            return $this->error('El enlace es inválido o ha expirado.', 422);
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $tokens->deleteUserToken($request->token);

            return $this->error('No existe un usuario con ese correo.', 404);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        $tokens->deleteUserToken($request->token);

        return $this->success(
            null,
            'Contraseña actualizada correctamente.'
        );
    }

    public function sendTouristResetPasswordLink(
        Request $request,
        PHPMailerService $mailer,
        PasswordResetTokenService $tokens
    ) {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico debe tener un formato válido.',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $tourist = Tourist::where('email', $request->email)->first();

        if (! $tourist) {
            return $this->error('No existe un turista con ese correo.', 404);
        }

        $token = $tokens->generateTouristToken($request->email);

        $frontendUrl = rtrim(config('app.frontend_url'), '/');

        $link = "{$frontendUrl}/cambio-contrasena-turista?token=" . urlencode($token);

        $body = "
            <h2>Actualización de contraseña</h2>
            <p>Haz clic en el siguiente enlace para actualizar tu contraseña:</p>
            <p><a href='{$link}'>Actualizar contraseña</a></p>
            <p>Este enlace expira en 2 horas.</p>
        ";

        $sent = $mailer->send(
            $request->email,
            'Actualiza tu contraseña en Digitour',
            $body
        );

        if (! $sent) {
            return $this->error('No se pudo enviar el correo.', 500);
        }

        return $this->success(
            null,
            'Correo enviado correctamente.'
        );
    }

    public function resetTouristPassword(
        Request $request,
        PasswordResetTokenService $tokens
    ) {
        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'token.required' => 'El token de recuperación es obligatorio.',
            'password.required' => 'La nueva contraseña es obligatoria.',
            'password.min' => 'La nueva contraseña debe tener al menos 6 caracteres.',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422);
        }

        $email = $tokens->getTouristEmailByToken($request->token);

        if (! $email) {
            return $this->error('El enlace es inválido o ha expirado.', 422);
        }

        $tourist = Tourist::where('email', $email)->first();

        if (! $tourist) {
            $tokens->deleteTouristToken($request->token);

            return $this->error('No existe un turista con ese correo.', 404);
        }

        $tourist->update([
            'password' => Hash::make($request->password),
        ]);

        $tokens->deleteTouristToken($request->token);

        return $this->success(
            null,
            'Contraseña actualizada correctamente.'
        );
    }

    private function validateBusinessAdminStatus(User $user)
    {
        if ((int) $user->role_id !== 2) {
            return null;
        }

        if (! $user->business) {
            return $this->error('El administrador de negocio no tiene un negocio asociado.', 403);
        }

        $statusName = strtolower($user->business->status?->name ?? '');

        if ($statusName === 'activo') {
            return null;
        }

        if ($statusName === 'inactivo') {
            return $this->error('Tu negocio se encuentra inactivo. No puedes iniciar sesión.', 403);
        }

        if ($statusName === 'deshabilitado') {
            return $this->error('Tu negocio se encuentra deshabilitado. No puedes iniciar sesión.', 403);
        }

        return $this->error('Tu negocio no se encuentra activo. No puedes iniciar sesión.', 403);
    }
}