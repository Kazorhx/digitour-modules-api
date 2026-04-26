<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'header' => ['required', 'string', 'max:255'],
            'text_1' => ['nullable', 'string'],
            'text_2' => ['nullable', 'string'],
            'text_3' => ['nullable', 'string'],
            'slug' => ['nullable', 'string', 'max:255'],
            'event_datetime' => ['required', 'date'],
        ];
    }
}
