<?php

namespace App\Http\Requests;

use App\Models\Quiz;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $quiz = $this->route('quiz');

        $quizId = $quiz instanceof Quiz
            ? $quiz->id
            : $quiz;

        return [
            'question_text' => [
                'required',
                'string',
            ],

            'type' => [
                'required',
                Rule::in(['mcq', 'truefalse', 'multiselect']),
            ],

            'points' => [
                'required',
                'numeric',
                'between:0.01,999999.99',
            ],

            'position' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('questions', 'position')
                    ->where(fn ($query) => $query->where('quiz_id', $quizId)),
            ],

            'explanation' => [
                'nullable',
                'string',
            ],

            'options' => [
                'required',
                'array',
                'min:2',
            ],

            'options.*.option_text' => [
                'required',
                'string',
                'max:255',
            ],

            'options.*.is_correct' => [
                'required',
                'boolean',
            ],

            'options.*.position' => [
                'required',
                'integer',
                'min:1',
                'distinct',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $options = $this->input('options', []);

            if (! is_array($options) || count($options) < 2) {
                return;
            }

            $type = $this->input('type');

            $correctCount = collect($options)
                ->filter(fn ($option) =>
                    filter_var(
                        $option['is_correct'] ?? false,
                        FILTER_VALIDATE_BOOLEAN
                    )
                )
                ->count();

            if ($type === 'mcq' && $correctCount !== 1) {
                $validator->errors()->add(
                    'options',
                    'An MCQ question must have exactly one correct option.'
                );
            }

            if ($type === 'truefalse') {
                if (count($options) !== 2) {
                    $validator->errors()->add(
                        'options',
                        'A true/false question must have exactly two options.'
                    );
                }

                if ($correctCount !== 1) {
                    $validator->errors()->add(
                        'options',
                        'A true/false question must have exactly one correct option.'
                    );
                }
            }

            if ($type === 'multiselect' && $correctCount < 2) {
                $validator->errors()->add(
                    'options',
                    'A multiselect question must have at least two correct options.'
                );
            }
        });
    }
}