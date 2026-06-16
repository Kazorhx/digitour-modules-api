<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RedeemPromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'custom_service_price' => [
                'sometimes',
                'required_with:custom_discount_percentage',
                'numeric',
                'min:1',
            ],

            'custom_discount_percentage' => [
                'sometimes',
                'required_with:custom_service_price',
                'numeric',
                'min:0',
                'max:100',
            ],

            'define_permanent' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'custom_service_price.required_with' => 'El precio personalizado es obligatorio cuando se envía un porcentaje de descuento personalizado.',
            'custom_service_price.numeric' => 'El precio personalizado debe ser un número válido.',
            'custom_service_price.min' => 'El precio personalizado debe ser mayor a 0.',

            'custom_discount_percentage.required_with' => 'El porcentaje de descuento personalizado es obligatorio cuando se envía un precio personalizado.',
            'custom_discount_percentage.numeric' => 'El porcentaje de descuento personalizado debe ser un número válido.',
            'custom_discount_percentage.min' => 'El porcentaje de descuento personalizado no puede ser negativo.',
            'custom_discount_percentage.max' => 'El porcentaje de descuento personalizado no puede superar el 100%.',

            'define_permanent.boolean' => 'El campo definir permanente debe ser verdadero o falso.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $definePermanent = filter_var(
                $this->input('define_permanent', false),
                FILTER_VALIDATE_BOOLEAN
            );

            if (! $definePermanent) {
                return;
            }

            if (! $this->has('custom_service_price') || ! $this->has('custom_discount_percentage')) {
                $validator->errors()->add(
                    'define_permanent',
                    'Para definir el cambio como permanente debes enviar el precio personalizado y el porcentaje de descuento personalizado.'
                );
            }
        });
    }
}