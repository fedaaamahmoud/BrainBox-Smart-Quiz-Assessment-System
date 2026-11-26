<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuestionRequest;
use App\Http\Requests\UpdateQuestionRequest;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Models\Quiz;
use App\Services\QuestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class QuestionController extends Controller
{
    public function __construct(
        private readonly QuestionService $questionService
    ) {}

    public function index(Quiz $quiz)
    {
        Gate::authorize('viewAny', [Question::class, $quiz]);

        $questions = $this->questionService->paginateForQuiz($quiz);

        return QuestionResource::collection($questions);
    }

    public function store(
        StoreQuestionRequest $request,
        Quiz $quiz
    ) {
        Gate::authorize('create', [Question::class, $quiz]);

        $question = $this->questionService->create(
            $quiz,
            $request->validated()
        );

        if (! $question) {
            return response()->json([
                'message' => 'Questions cannot be added after quiz attempts have started.',
            ], 409);
        }

        return (new QuestionResource($question))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Quiz $quiz, Question $question)
    {
        Gate::authorize('view', $question);

        $question->load('options');

        return new QuestionResource($question);
    }

    public function update(
        UpdateQuestionRequest $request,
        Quiz $quiz,
        Question $question
    ) {
        Gate::authorize('update', $question);

        $updated = $this->questionService->update(
            $quiz,
            $question,
            $request->validated()
        );

        if (! $updated) {
            return response()->json([
                'message' => 'Questions cannot be modified after quiz attempts have started.',
            ], 409);
        }

        $question->refresh()->load('options');

        return new QuestionResource($question);
    }

    public function destroy(
        Quiz $quiz,
        Question $question
    ): JsonResponse {
        Gate::authorize('delete', $question);

        $deleted = $this->questionService->delete(
            $quiz,
            $question
        );

        if (! $deleted) {
            return response()->json([
                'message' => 'Questions cannot be deleted after quiz attempts have started.',
            ], 409);
        }

        return response()->json([
            'message' => 'Question deleted successfully.',
        ]);
    }
}
