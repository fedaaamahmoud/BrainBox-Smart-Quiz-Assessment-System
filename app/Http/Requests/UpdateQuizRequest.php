<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Quiz;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class UpdateQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'sometimes',
                'required',
                'string',
                'min:3',
                'max:255',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'duration_minutes' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
                'max:1440',
            ],

            'max_attempts' => [
                'sometimes',
                'nullable',
                'integer',
                'min:1',
            ],

            'pass_percentage' => [
                'sometimes',
                'required',
                'numeric',
                'between:0,100',
            ],

            'status' => [
                'sometimes',
                'required',
                Rule::in(['draft', 'published', 'archived']),
            ],

            'available_from' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'available_until' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'shuffle_questions' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
   {
    $validator->after(function (Validator $validator) {

        // Do not compare invalid date values.
        if (
            $validator->errors()->has('available_from') ||
            $validator->errors()->has('available_until')
        ) {
            return;
        }

        $quiz = $this->route('quiz');

        if (! $quiz instanceof Quiz) {
            return;
        }

        // Use submitted values when present,
        // otherwise use the existing database values.
        $startDate = $this->exists('available_from')
            ? $this->input('available_from')
            : $quiz->available_from;

        $endDate = $this->exists('available_until')
            ? $this->input('available_until')
            : $quiz->available_until;

        if (! $startDate || ! $endDate) {
            return;
        }

        if (Carbon::parse($endDate)->lt(Carbon::parse($startDate))) {
            $validator->errors()->add(
                'available_until',
                'The end date must be after or equal to the start date.'
            );
        }
    });
   }
}