<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'min:3',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'duration_minutes' => [
                'required',
                'integer',
                'min:1',
                'max:1440',
            ],

            'max_attempts' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'pass_percentage' => [
                'required',
                'numeric',
                'between:0,100',
            ],

            'status' => [
                'sometimes',
                Rule::in(['draft', 'published', 'archived']),
            ],

            'available_from' => [
                'nullable',
                'date',
            ],

            'available_until' => [
                'nullable',
                'date',
                'after_or_equal:available_from',
            ],

            'shuffle_questions' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Quiz title is required.',

            'duration_minutes.required' => 'Quiz duration is required.',

            'duration_minutes.min' => 'Quiz duration must be at least one minute.',

            'pass_percentage.between' => 'Pass percentage must be between 0 and 100.',

            'status.in' => 'Invalid quiz status.',

            'available_until.after_or_equal' =>
                'The end date must be after or equal to the start date.',
        ];
    }
}