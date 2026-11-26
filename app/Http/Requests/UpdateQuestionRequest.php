<?php

namespace App\Http\Requests;

use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $quiz = $this->route('quiz');
        $question = $this->route('question');

        $quizId = $quiz instanceof Quiz
            ? $quiz->id
            : $quiz;

        $questionId = $question instanceof Question
            ? $question->id
            : $question;

        return [
            'question_text' => [
                'sometimes',
                'required',
                'string',
            ],

            'type' => [
                'sometimes',
                'required',
                Rule::in(['mcq', 'truefalse', 'multiselect']),
            ],

            'points' => [
                'sometimes',
                'required',
                'numeric',
                'between:0.01,999999.99',
            ],

            'position' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
                Rule::unique('questions', 'position')
                    ->where(fn ($query) => $query->where('quiz_id', $quizId))
                    ->ignore($questionId),
            ],

            'explanation' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'options' => [
                'sometimes',
                'required',
                'array',
                'min:2',
            ],

            'options.*.option_text' => [
                'required_with:options',
                'string',
                'max:255',
            ],

            'options.*.is_correct' => [
                'required_with:options',
                'boolean',
            ],

            'options.*.position' => [
                'required_with:options',
                'integer',
                'min:1',
                'distinct',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $question = $this->route('question');

            if (! $question instanceof Question) {
                return;
            }

            $optionsWereSent = $this->exists('options');

            $typeWasSent = $this->exists('type');

            if (! $optionsWereSent && ! $typeWasSent) {
                return;
            }

            $type = $this->input('type', $question->type);

            $options = $optionsWereSent
                ? $this->input('options', [])
                : $question->options->map(fn ($option) => [
                    'option_text' => $option->option_text,
                    'is_correct' => $option->is_correct,
                    'position' => $option->position,
                ])->all();

            if (! is_array($options) || count($options) < 2) {
                $validator->errors()->add(
                    'options',
                    'A question must have at least two options.'
                );

                return;
            }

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
                if (count($options) !== 2 || $correctCount !== 1) {
                    $validator->errors()->add(
                        'options',
                        'A true/false question must have exactly two options and one correct answer.'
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