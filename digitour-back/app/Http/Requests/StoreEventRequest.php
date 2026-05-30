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
            'header' => ['required', 'string', 'max:255'],
            'text_1' => ['nullable', 'string'],
            'text_2' => ['nullable', 'string'],
            'text_3' => ['nullable', 'string'],
            'slug' => ['nullable', 'string', 'max:255'],
            'event_datetime' => ['required', 'date'],
            'reward_points' => ['required', 'integer', 'min:0'],
            'main_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'organizers' => ['sometimes', 'array'],
            'organizers.*.business_id' => ['required', 'integer', 'distinct', 'exists:businesses,id'],
            'organizers.*.role_label' => ['nullable', 'string', 'max:100'],
        ];
    }
}