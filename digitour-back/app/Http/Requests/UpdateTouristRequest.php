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
                'exists:digitour_db.communes,id',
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
}