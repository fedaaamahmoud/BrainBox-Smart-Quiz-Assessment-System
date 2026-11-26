<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuizRequest;
use App\Http\Requests\UpdateQuizRequest;
use App\Http\Resources\QuizResource;
use App\Models\Quiz;
use App\Services\QuizService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class QuizController extends Controller
{
    public function __construct(
        private readonly QuizService $quizService
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Quiz::class);

        $quizzes = $this->quizService->paginateFor(
            $request->user()
        );

        return QuizResource::collection($quizzes);
    }

    public function store(StoreQuizRequest $request)
    {
        Gate::authorize('create', Quiz::class);

        $quiz = $this->quizService->create(
            $request->validated(),
            $request->user()
        );

        return (new QuizResource($quiz))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Quiz $quiz)
    {
        Gate::authorize('view', $quiz);

        $quiz->load('creator')
            ->loadCount('questions');

        return new QuizResource($quiz);
    }

    public function update(
        UpdateQuizRequest $request,
        Quiz $quiz
    ) {
        Gate::authorize('update', $quiz);

        $quiz = $this->quizService->update(
            $quiz,
            $request->validated()
        );

        return new QuizResource($quiz);
    }

    public function destroy(Quiz $quiz): JsonResponse
    {
        Gate::authorize('delete', $quiz);

        if (! $this->quizService->delete($quiz)) {
            return response()->json([
                'message' => 'This quiz cannot be deleted because it has existing attempts.',
            ], 409);
        }

        return response()->json([
            'message' => 'Quiz deleted successfully.',
        ]);
    }
}
