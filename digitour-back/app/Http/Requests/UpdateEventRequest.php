<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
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
            'event_datetime' => ['sometimes', 'date'],
            'reward_points' => ['sometimes', 'integer', 'min:0'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'organizers' => ['sometimes', 'array'],
            'organizers.*.business_id' => ['required', 'integer', 'distinct', 'exists:businesses,id'],
            'organizers.*.role_label' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.string' => 'El título del evento debe ser un texto válido.',
            'title.max' => 'El título del evento no puede superar los 255 caracteres.',

            'header.string' => 'El encabezado del evento debe ser un texto válido.',
            'header.max' => 'El encabezado del evento no puede superar los 255 caracteres.',

            'text_1.string' => 'El texto 1 del evento debe ser un texto válido.',
            'text_2.string' => 'El texto 2 del evento debe ser un texto válido.',
            'text_3.string' => 'El texto 3 del evento debe ser un texto válido.',

            'slug.string' => 'El slug del evento debe ser un texto válido.',
            'slug.max' => 'El slug del evento no puede superar los 255 caracteres.',

            'event_datetime.date' => 'La fecha y hora del evento debe tener un formato válido.',

            'reward_points.integer' => 'Los puntos de recompensa del evento deben ser un número entero.',
            'reward_points.min' => 'Los puntos de recompensa del evento no pueden ser negativos.',

            'capacity.integer' => 'La capacidad del evento debe ser un número entero.',
            'capacity.min' => 'La capacidad del evento no puede ser negativa.',

            'organizers.array' => 'Los organizadores del evento deben enviarse como una lista.',

            'organizers.*.business_id.required' => 'Cada organizador debe tener un negocio asociado.',
            'organizers.*.business_id.integer' => 'El negocio del organizador debe ser un ID válido.',
            'organizers.*.business_id.distinct' => 'No se puede repetir el mismo negocio como organizador.',
            'organizers.*.business_id.exists' => 'Uno de los negocios organizadores no existe.',

            'organizers.*.role_label.string' => 'El rol del organizador debe ser un texto válido.',
            'organizers.*.role_label.max' => 'El rol del organizador no puede superar los 100 caracteres.',
        ];
    }
}