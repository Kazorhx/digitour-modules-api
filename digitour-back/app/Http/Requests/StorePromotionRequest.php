<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'promotion_type' => [
                'required',
                'string',
                'in:discount,gift',
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'required',
                'string',
            ],

            'service_price' => [
                'nullable',
                'numeric',
                'min:1',
            ],

            'discount_percentage' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'required_points' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'highlight_text' => [
                'nullable',
                'string',
                'max:255',
            ],

            'available_promotions' => [
                'required',
                'integer',
                'min:0',
            ],

            'main_image' => [
                'required',
                'image',
                'mimes:jpeg,jpg,png,webp,avif',
                'max:5120',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $promotionType = strtolower(trim((string) $this->input('promotion_type')));

            if ($promotionType === 'discount') {
                if (! $this->filled('service_price')) {
                    $validator->errors()->add(
                        'service_price',
                        'El precio del servicio es obligatorio para promociones de descuento.'
                    );
                }

                if (! $this->filled('discount_percentage')) {
                    $validator->errors()->add(
                        'discount_percentage',
                        'El porcentaje de descuento es obligatorio para promociones de descuento.'
                    );
                }

                if ($this->filled('required_points')) {
                    $validator->errors()->add(
                        'required_points',
                        'Los puntos requeridos se calculan automáticamente en promociones de descuento.'
                    );
                }

                if ($this->filled('highlight_text')) {
                    $validator->errors()->add(
                        'highlight_text',
                        'El texto llamativo se genera automáticamente en promociones de descuento.'
                    );
                }
            }

            if ($promotionType === 'gift') {
                if (! $this->filled('required_points')) {
                    $validator->errors()->add(
                        'required_points',
                        'Los puntos requeridos son obligatorios para promociones tipo regalo.'
                    );
                }

                if (! $this->filled('highlight_text')) {
                    $validator->errors()->add(
                        'highlight_text',
                        'El texto llamativo es obligatorio para promociones tipo regalo.'
                    );
                }

                if ($this->filled('service_price')) {
                    $validator->errors()->add(
                        'service_price',
                        'Las promociones tipo regalo no deben tener precio de servicio.'
                    );
                }

                if ($this->filled('discount_percentage')) {
                    $validator->errors()->add(
                        'discount_percentage',
                        'Las promociones tipo regalo no deben tener porcentaje de descuento.'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'promotion_type.required' => 'El tipo de promoción es obligatorio.',
            'promotion_type.in' => 'El tipo de promoción debe ser discount o gift.',

            'title.required' => 'El título de la promoción es obligatorio.',
            'title.string' => 'El título de la promoción debe ser texto.',
            'title.max' => 'El título de la promoción no puede superar los 255 caracteres.',

            'description.required' => 'La descripción de la promoción es obligatoria.',
            'description.string' => 'La descripción de la promoción debe ser texto.',

            'service_price.numeric' => 'El precio del servicio debe ser numérico.',
            'service_price.min' => 'El precio del servicio debe ser mayor a 0.',

            'discount_percentage.numeric' => 'El porcentaje de descuento debe ser numérico.',
            'discount_percentage.min' => 'El porcentaje de descuento no puede ser negativo.',
            'discount_percentage.max' => 'El porcentaje de descuento no puede superar el 100%.',

            'required_points.integer' => 'Los puntos requeridos deben ser un número entero.',
            'required_points.min' => 'Los puntos requeridos deben ser mayor a 0.',

            'highlight_text.string' => 'El texto llamativo debe ser texto.',
            'highlight_text.max' => 'El texto llamativo no puede superar los 255 caracteres.',

            'available_promotions.required' => 'La cantidad de promociones disponibles es obligatoria.',
            'available_promotions.integer' => 'La cantidad de promociones disponibles debe ser un número entero.',
            'available_promotions.min' => 'La cantidad de promociones disponibles no puede ser negativa.',

            'main_image.required' => 'La imagen principal es obligatoria.',
            'main_image.image' => 'El archivo debe ser una imagen válida.',
            'main_image.mimes' => 'La imagen debe ser de tipo jpg, jpeg, png, webp o avif.',
            'main_image.max' => 'La imagen no puede superar los 5 MB.',
        ];
    }
}