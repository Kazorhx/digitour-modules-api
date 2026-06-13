<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'header' => ['sometimes', 'nullable', 'string', 'max:255'],
            'text_1' => ['sometimes', 'nullable', 'string'],
            'text_2' => ['sometimes', 'nullable', 'string'],
            'text_3' => ['sometimes', 'nullable', 'string'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255'],
            'organizers' => ['sometimes', 'array'],
            'organizers.*.business_id' => ['required', 'integer', 'distinct', 'exists:businesses,id'],
            'organizers.*.role_label' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.string' => 'El título del pack debe ser un texto válido.',
            'title.max' => 'El título del pack no puede superar los 255 caracteres.',

            'header.string' => 'El encabezado del pack debe ser un texto válido.',
            'header.max' => 'El encabezado del pack no puede superar los 255 caracteres.',

            'text_1.string' => 'El texto 1 del pack debe ser un texto válido.',
            'text_2.string' => 'El texto 2 del pack debe ser un texto válido.',
            'text_3.string' => 'El texto 3 del pack debe ser un texto válido.',

            'slug.string' => 'El slug del pack debe ser un texto válido.',
            'slug.max' => 'El slug del pack no puede superar los 255 caracteres.',

            'organizers.array' => 'Los organizadores del pack deben enviarse como una lista.',

            'organizers.*.business_id.required' => 'Cada organizador debe tener un negocio asociado.',
            'organizers.*.business_id.integer' => 'El negocio del organizador debe ser un ID válido.',
            'organizers.*.business_id.distinct' => 'No se puede repetir el mismo negocio como organizador.',
            'organizers.*.business_id.exists' => 'Uno de los negocios organizadores no existe.',

            'organizers.*.role_label.string' => 'El rol del organizador debe ser un texto válido.',
            'organizers.*.role_label.max' => 'El rol del organizador no puede superar los 100 caracteres.',
        ];
    }
}