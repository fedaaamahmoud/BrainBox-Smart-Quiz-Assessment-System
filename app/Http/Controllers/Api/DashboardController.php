<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\AttemptService;

class DashboardController extends Controller
{
    /**
     * Admin dashboard statistics.
     */
    public function admin(): JsonResponse
    {
        $completedAttemptsQuery = QuizAttempt::query()
            ->whereIn('status', ['submitted', 'expired']);

        $completedCount = (clone $completedAttemptsQuery)->count();

        $passedCount = (clone $completedAttemptsQuery)
            ->where('is_passed', true)
            ->count();

        $passRate = $completedCount > 0
            ? round(($passedCount / $completedCount) * 100, 2)
            : 0;

        $statistics = [
            'users' => [
                'total' => User::count(),
                'students' => User::where('role', 'student')->count(),
                'admins' => User::where('role', 'admin')->count(),
            ],

            'quizzes' => [
                'total' => Quiz::count(),
                'published' => Quiz::where('status', 'published')->count(),
                'draft' => Quiz::where('status', 'draft')->count(),
                'archived' => Quiz::where('status', 'archived')->count(),
            ],

            'questions' => [
                'total' => Question::count(),
            ],

            'attempts' => [
                'total' => QuizAttempt::count(),
                'in_progress' => QuizAttempt::where(
                    'status',
                    'in_progress'
                )->count(),

                'completed' => $completedCount,
                'passed' => $passedCount,
                'failed' => $completedCount - $passedCount,
                'pass_rate' => $passRate,
            ],
        ];

        $recentQuizzes = Quiz::query()
            ->with('creator:id,name,email')
            ->withCount('questions')
            ->latest()
            ->limit(5)
            ->get();

        $recentAttempts = QuizAttempt::query()
            ->with([
                'user:id,name,email',
                'quiz:id,title',
            ])
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'message' => 'Admin dashboard retrieved successfully.',
            'data' => [
                'statistics' => $statistics,

                'recent_quizzes' => $recentQuizzes,

                'recent_attempts' => $recentAttempts,
            ],
        ]);
    }

    /**
     * Student dashboard statistics.
     */
    public function student(
    Request $request,
    AttemptService $attemptService
   ): JsonResponse
    {
        $user = $request->user();

        $attemptService->expireOverdueAttempts($user);

        $completedAttempts = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['submitted', 'expired']);

        $completedCount = (clone $completedAttempts)->count();

        $passedCount = (clone $completedAttempts)
            ->where('is_passed', true)
            ->count();

        $averagePercentage = (clone $completedAttempts)
            ->avg('percentage');

        $availableQuizzesQuery = Quiz::query()
            ->where('status', 'published')
            ->where(function ($query) {
                $query->whereNull('available_from')
                    ->orWhere('available_from', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('available_until')
                    ->orWhere('available_until', '>=', now());
            });

        $activeAttempts = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->where('status', 'in_progress')
            ->with('quiz:id,title,duration_minutes')
            ->latest()
            ->get();

        $recentAttempts = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->with('quiz:id,title')
            ->latest()
            ->limit(10)
            ->get();

        $availableQuizzes = (clone $availableQuizzesQuery)
            ->with('creator:id,name')
            ->withCount('questions')
            ->latest()
            ->limit(5)
            ->get();

        $statistics = [
            'attempts' => [
                'total' => QuizAttempt::where(
                    'user_id',
                    $user->id
                )->count(),

                'completed' => $completedCount,

                'in_progress' => QuizAttempt::where(
                    'user_id',
                    $user->id
                )->where('status', 'in_progress')->count(),

                'passed' => $passedCount,

                'failed' => $completedCount - $passedCount,

                'average_percentage' => round(
                    (float) ($averagePercentage ?? 0),
                    2
                ),
            ],

            'quizzes' => [
                'available' => (clone $availableQuizzesQuery)->count(),
            ],
        ];

        return response()->json([
            'message' => 'Student dashboard retrieved successfully.',
            'data' => [
                'statistics' => $statistics,

                'active_attempts' => $activeAttempts,

                'recent_attempts' => $recentAttempts,

                'available_quizzes' => $availableQuizzes,
            ],
        ]);
    }
}

