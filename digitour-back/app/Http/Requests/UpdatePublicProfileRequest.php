<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePublicProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:business_categories,id'],

            'title'  => ['sometimes', 'required', 'string', 'max:255'],
            'header' => ['sometimes', 'nullable', 'string', 'max:255'],
            'text_1' => ['sometimes', 'nullable', 'string'],
            'text_2' => ['sometimes', 'nullable', 'string'],

            'text_3'                        => ['sometimes', 'nullable', 'array'],
            'text_3.geolocation_reference'  => ['sometimes', 'nullable', 'string', 'max:500'],
            'text_3.opening_hours'          => ['sometimes', 'nullable', 'string', 'max:500'],
            'text_3.physical_address'       => ['sometimes', 'nullable', 'string', 'max:500'],

            'contact_details'            => ['sometimes', 'nullable', 'array'],
            'contact_details.phone'      => ['sometimes', 'nullable', 'string', 'max:50'],
            'contact_details.call_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'contact_details.email'      => ['sometimes', 'nullable', 'email', 'max:255'],

            'social_media'           => ['sometimes', 'nullable', 'array'],
            'social_media.instagram' => ['sometimes', 'nullable', 'string', 'max:500'],
            'social_media.facebook'  => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.integer' => 'La categoría debe ser un ID válido.',
            'category_id.exists'  => 'La categoría seleccionada no existe.',

            'title.required' => 'El título del perfil público es obligatorio.',
            'title.string'   => 'El título del perfil público debe ser un texto válido.',
            'title.max'      => 'El título del perfil público no puede superar los 255 caracteres.',

            'header.string' => 'El encabezado debe ser un texto válido.',
            'header.max'    => 'El encabezado no puede superar los 255 caracteres.',

            'text_1.string' => 'El texto principal debe ser un texto válido.',
            'text_2.string' => 'El texto secundario debe ser un texto válido.',

            'text_3.array' => 'La información adicional del negocio debe enviarse como un objeto.',

            'text_3.geolocation_reference.string' => 'La referencia de geolocalización debe ser un texto válido.',
            'text_3.geolocation_reference.max'    => 'La referencia de geolocalización no puede superar los 500 caracteres.',

            'text_3.opening_hours.string' => 'Los horarios deben ser un texto válido.',
            'text_3.opening_hours.max'    => 'Los horarios no pueden superar los 500 caracteres.',

            'text_3.physical_address.string' => 'La ubicación física debe ser un texto válido.',
            'text_3.physical_address.max'    => 'La ubicación física no puede superar los 500 caracteres.',

            'contact_details.array' => 'Los datos de contacto deben enviarse como un objeto.',

            'contact_details.phone.string'      => 'El teléfono debe ser un texto válido.',
            'contact_details.phone.max'         => 'El teléfono no puede superar los 50 caracteres.',
            'contact_details.call_phone.string' => 'El teléfono de llamadas debe ser un texto válido.',
            'contact_details.call_phone.max'    => 'El teléfono de llamadas no puede superar los 50 caracteres.',

            'contact_details.email.email' => 'El email debe tener un formato válido.',
            'contact_details.email.max'   => 'El email no puede superar los 255 caracteres.',

            'social_media.array' => 'Las redes sociales deben enviarse como un objeto.',

            'social_media.instagram.string' => 'Instagram debe ser un texto válido.',
            'social_media.instagram.max'    => 'Instagram no puede superar los 500 caracteres.',

            'social_media.facebook.string'  => 'Facebook debe ser un texto válido.',
            'social_media.facebook.max'     => 'Facebook no puede superar los 500 caracteres.',
        ];
    }
}