<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'header' => ['sometimes', 'nullable', 'string', 'max:255'],
            'text_1' => ['nullable', 'string'],
            'text_2' => ['nullable', 'string'],
            'text_3' => ['nullable', 'string'],
            'slug' => ['nullable', 'string', 'max:255'],
            'event_datetime' => ['required', 'date'],
            'reward_points' => ['required', 'integer', 'min:0'],
            'capacity' => ['nullable', 'integer', 'min:0'],
            'main_image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp,avif', 'max:5120'],
            'organizers' => ['sometimes', 'array'],
            'organizers.*.business_id' => ['required', 'integer', 'distinct', 'exists:businesses,id'],
            'organizers.*.role_label' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'El título del evento es obligatorio.',
            'title.string' => 'El título del evento debe ser un texto válido.',
            'title.max' => 'El título del evento no puede superar los 255 caracteres.',

            'header.required' => 'El encabezado del evento es obligatorio.',
            'header.string' => 'El encabezado del evento debe ser un texto válido.',
            'header.max' => 'El encabezado del evento no puede superar los 255 caracteres.',

            'text_1.string' => 'El texto 1 del evento debe ser un texto válido.',
            'text_2.string' => 'El texto 2 del evento debe ser un texto válido.',
            'text_3.string' => 'El texto 3 del evento debe ser un texto válido.',

            'slug.string' => 'El slug del evento debe ser un texto válido.',
            'slug.max' => 'El slug del evento no puede superar los 255 caracteres.',

            'event_datetime.required' => 'La fecha y hora del evento es obligatoria.',
            'event_datetime.date' => 'La fecha y hora del evento debe tener un formato válido.',

            'reward_points.required' => 'Los puntos de recompensa del evento son obligatorios.',
            'reward_points.integer' => 'Los puntos de recompensa del evento deben ser un número entero.',
            'reward_points.min' => 'Los puntos de recompensa del evento no pueden ser negativos.',

            'capacity.integer' => 'La capacidad del evento debe ser un número entero.',
            'capacity.min' => 'La capacidad del evento no puede ser negativa.',

            'main_image.required' => 'La imagen principal del evento es obligatoria.',
            'main_image.image' => 'El archivo debe ser una imagen válida.',
            'main_image.mimes' => 'La imagen principal debe estar en formato jpg, jpeg, png, webp o avif.',
            'main_image.max' => 'La imagen principal no puede superar los 5 MB.',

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