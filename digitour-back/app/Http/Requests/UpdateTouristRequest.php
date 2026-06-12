<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTouristRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tourist = $this->route('tourist');

        return [
            'nickname' => [
                'sometimes',
                'required',
                'string',
                'max:50',
            ],

            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
                Rule::unique('tourists', 'phone')
                    ->ignore($tourist->id),
            ],

            'email' => [
                'sometimes',
                'required',
                'email',
                'max:100',
                Rule::unique('tourists', 'email')
                    ->ignore($tourist->id),
            ],

            'commune_id' => [
                'sometimes',
                'nullable',
                'integer',
            ],

            'birth_year' => [
                'sometimes',
                'nullable',
                'integer',
            ],

            'gender' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nickname.required' => 'El nickname es obligatorio cuando se envía.',
            'nickname.string' => 'El nickname debe ser un texto válido.',
            'nickname.max' => 'El nickname no puede superar los 50 caracteres.',

            'phone.string' => 'El teléfono debe ser un texto válido.',
            'phone.max' => 'El teléfono no puede superar los 20 caracteres.',
            'phone.unique' => 'El teléfono ingresado ya está en uso.',

            'email.required' => 'El email es obligatorio cuando se envía.',
            'email.email' => 'El email debe tener un formato válido.',
            'email.max' => 'El email no puede superar los 100 caracteres.',
            'email.unique' => 'El email ingresado ya está en uso.',

            'commune_id.integer' => 'La comuna debe ser un ID válido.',

            'birth_year.integer' => 'El año de nacimiento debe ser un número entero.',

            'gender.string' => 'El género debe ser un texto válido.',
        ];
    }
}