<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBusinessAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $userId = $user instanceof User ? $user->id : $user;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'email' => [
                'sometimes',
                'email',
                'max:255',
                Rule::unique('digitour_db.users', 'email')->ignore($userId),
            ],
            'status_id' => [
                'sometimes',
                'integer',
                Rule::exists('digitour_db.statuses', 'id'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.string' => 'El nombre debe ser un texto válido.',
            'name.max' => 'El nombre no puede superar los 255 caracteres.',

            'phone.string' => 'El teléfono debe ser un texto válido.',
            'phone.max' => 'El teléfono no puede superar los 20 caracteres.',

            'email.email' => 'El email debe tener un formato válido.',
            'email.max' => 'El email no puede superar los 255 caracteres.',
            'email.unique' => 'El email ingresado ya está en uso.',

            'status_id.integer' => 'El estado debe ser un ID válido.',
            'status_id.exists' => 'El estado seleccionado no existe.',
        ];
    }
}