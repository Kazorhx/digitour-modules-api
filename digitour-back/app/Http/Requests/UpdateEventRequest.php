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
            'header' => ['sometimes', 'string', 'max:255'],
            'text_1' => ['sometimes', 'nullable', 'string'],
            'text_2' => ['sometimes', 'nullable', 'string'],
            'text_3' => ['sometimes', 'nullable', 'string'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255'],
            'event_datetime' => ['sometimes', 'date'],
            'organizers' => ['sometimes', 'array'],
        ];
    }
}