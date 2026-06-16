<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'sometimes',
                'required',
                'string',
            ],

            'service_price' => [
                'sometimes',
                'required',
                'numeric',
                'min:1',
            ],

            'discount_percentage' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'max:100',
            ],

            'required_points' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
            ],

            'highlight_text' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'available_promotions' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'El título de la promoción no puede estar vacío.',
            'title.string' => 'El título de la promoción debe ser texto.',
            'title.max' => 'El título de la promoción no puede superar los 255 caracteres.',

            'description.required' => 'La descripción de la promoción no puede estar vacía.',
            'description.string' => 'La descripción de la promoción debe ser texto.',

            'service_price.required' => 'El precio del servicio no puede estar vacío.',
            'service_price.numeric' => 'El precio del servicio debe ser numérico.',
            'service_price.min' => 'El precio del servicio debe ser mayor a 0.',

            'discount_percentage.required' => 'El porcentaje de descuento no puede estar vacío.',
            'discount_percentage.numeric' => 'El porcentaje de descuento debe ser numérico.',
            'discount_percentage.min' => 'El porcentaje de descuento no puede ser negativo.',
            'discount_percentage.max' => 'El porcentaje de descuento no puede superar el 100%.',

            'required_points.required' => 'Los puntos requeridos no pueden estar vacíos.',
            'required_points.integer' => 'Los puntos requeridos deben ser un número entero.',
            'required_points.min' => 'Los puntos requeridos deben ser mayor a 0.',

            'highlight_text.required' => 'El texto llamativo no puede estar vacío.',
            'highlight_text.string' => 'El texto llamativo debe ser texto.',
            'highlight_text.max' => 'El texto llamativo no puede superar los 255 caracteres.',

            'available_promotions.required' => 'La cantidad de promociones disponibles no puede estar vacía.',
            'available_promotions.integer' => 'La cantidad de promociones disponibles debe ser un número entero.',
            'available_promotions.min' => 'La cantidad de promociones disponibles no puede ser negativa.',
        ];
    }
}