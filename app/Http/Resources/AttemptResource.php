<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttemptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $remainingSeconds = 0;

        if (
            $this->status === 'in_progress' &&
            $this->expires_at
        ) {
            $remainingSeconds = max(
                0,
                now()->diffInSeconds($this->expires_at, false)
            );
        }

        return [
            'id' => $this->id,
            'quiz_id' => $this->quiz_id,
            'attempt_number' => $this->attempt_number,
            'status' => $this->status,

            'started_at' => $this->started_at,
            'expires_at' => $this->expires_at,
            'submitted_at' => $this->submitted_at,

            'remaining_seconds' => $remainingSeconds,

            'quiz' => $this->whenLoaded('quiz', function () {
                return [
                    'id' => $this->quiz->id,
                    'title' => $this->quiz->title,
                    'description' => $this->quiz->description,
                    'duration_minutes' => $this->quiz->duration_minutes,
                    'pass_percentage' => $this->quiz->pass_percentage,
                ];
            }),

            'questions' => $this->when(
            $this->relationLoaded('quiz') &&
            $this->quiz->relationLoaded('questions'),

            function () {
            $questions = $this->quiz->questions;

            $questionOrder = $this->question_order ?? [];

            if (!empty($questionOrder)) {
            $orderMap = array_flip($questionOrder);

            $questions = $questions
                ->sortBy(
                    fn ($question) => $orderMap[$question->id] ?? PHP_INT_MAX
                )
                ->values();
        }

        return QuestionResource::collection($questions);
        }
     ),

            'answers' => AttemptAnswerResource::collection(
                $this->whenLoaded('answers')
            ),

            // Results are hidden until the attempt is finalized.
            'result' => $this->when(
            $this->status !== 'in_progress',

            fn () => [
            'score' => $this->score,
            'total_points' => $this->total_points,
            'percentage' => $this->percentage,
            'is_passed' => $this->is_passed,

            'result_status' => $this->is_passed
            ? 'passed'
            : 'failed',
        ]
     ),

            'created_at' => $this->created_at,
        ];
    }
}
