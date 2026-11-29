<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveAttemptAnswerRequest;
use App\Http\Resources\AttemptAnswerResource;
use App\Http\Resources\AttemptResource;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\AttemptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AttemptController extends Controller
{
    public function __construct(
        private readonly AttemptService $attemptService
    ) {
    }

    /**
     * Start a new attempt.
     */
    public function start(Request $request, Quiz $quiz): JsonResponse
    {
        $attempt = $this->attemptService->startAttempt(
            $quiz,
            $request->user()
        );

        return response()->json([
            'message' => 'Quiz attempt started successfully.',
            'data' => new AttemptResource($attempt),
        ], 201);
    }

    /**
     * Show an attempt.
     */
    public function show(
        Request $request,
        QuizAttempt $attempt
    ): JsonResponse {

        $attempt = $this->attemptService->getAttempt(
            $attempt,
            $request->user()
        );

        return response()->json([
            'message' => 'Attempt retrieved successfully.',
            'data' => new AttemptResource($attempt),
        ]);
    }

    /**
     * Save or update an answer.
     */
    public function saveAnswer(
        SaveAttemptAnswerRequest $request,
        QuizAttempt $attempt,
        Question $question
    ): JsonResponse {

        $answer = $this->attemptService->saveAnswer(
            $attempt,
            $question,
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Answer saved successfully.',
            'data' => new AttemptAnswerResource($answer),
        ]);
    }

    /**
     * Submit an attempt and calculate its result.
     */
    public function submit(
        Request $request,
        QuizAttempt $attempt
    ): JsonResponse {

        $attempt = $this->attemptService->submitAttempt(
            $attempt,
            $request->user()
        );

        return response()->json([
            'message' => $attempt->status === 'expired'
                ? 'Attempt time expired. Your result has been calculated.'
                : 'Attempt submitted successfully.',

            'data' => new AttemptResource($attempt),
        ]);
    }

    /**
     * Get the authenticated student's attempt history.
     */
    public function history(
        Request $request
    ): AnonymousResourceCollection {

        $this->attemptService->expireOverdueAttempts(
            $request->user()
        );

        $attempts = QuizAttempt::query()
            ->where('user_id', $request->user()->id)
            ->with([
                'quiz',
                'answers.selectedOptions',
                'answers.attempt',
            ])
            ->latest()
            ->paginate(15);

        return AttemptResource::collection($attempts);
    }
}
