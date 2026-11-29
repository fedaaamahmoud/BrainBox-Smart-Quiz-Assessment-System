<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveAttemptAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'selected_option_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'selected_option_ids.*' => [
                'required',
                'integer',
                'distinct',
            ],
        ];
    }
}
