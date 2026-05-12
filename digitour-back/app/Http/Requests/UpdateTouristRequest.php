<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTouristRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nickname' => ['sometimes', 'string', 'max:50'],

            'phone' => [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('tourists', 'phone')
                    ->ignore($this->route('tourist')->id),
            ],

            'email' => [
                'sometimes',
                'email',
                'max:100',
                Rule::unique('tourists', 'email')
                    ->ignore($this->route('tourist')->id),
            ],

            'commune_id' => [
                'sometimes',
                'integer',
                'exists:digitour_db.communes,id',
            ],

            'birth_year' => ['sometimes', 'integer'],

            'gender' => ['sometimes', 'string'],
        ];
    }
}