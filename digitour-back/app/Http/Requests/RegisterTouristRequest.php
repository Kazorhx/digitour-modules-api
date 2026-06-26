<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class RegisterTouristRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nickname')) {
            $this->merge([
                'nickname' => trim($this->nickname),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'nickname' => [
                'required',
                'string',
                'min:2',
                'max:20',
                'unique:digitour_db.tourists,nickname',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:digitour_db.tourists,email',
            ],
            'password' => [
                'required',
                'string',
                'min:6',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nickname.required' => 'El nombre de usuario es obligatorio.',
            'nickname.string' => 'El nombre de usuario debe ser un texto válido.',
            'nickname.min' => 'El nombre de usuario debe tener al menos 2 caracteres.',
            'nickname.max' => 'El nombre de usuario no puede superar los 20 caracteres.',
            'nickname.unique' => 'El nombre de usuario ya existe, elige otro por favor.',

            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico debe tener un formato válido.',
            'email.max' => 'El correo electrónico no puede superar los 255 caracteres.',
            'email.unique' => 'El correo electrónico ya está registrado, usa otro por favor.',

            'password.required' => 'La contraseña es obligatoria.',
            'password.string' => 'La contraseña debe ser un texto válido.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => $validator->errors()->first(),
            'code' => 422,
        ], 422));
    }
}