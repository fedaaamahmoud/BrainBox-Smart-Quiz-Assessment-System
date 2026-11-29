<?php

namespace App\Services;

use App\Models\AttemptAnswer;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AttemptService
{
    /**
     * Start a new quiz attempt.
     */
    public function startAttempt(Quiz $quiz, User $user): QuizAttempt
    {
        return DB::transaction(function () use ($quiz, $user) {

            $quiz = Quiz::query()
                ->whereKey($quiz->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                $quiz->status !== 'published',
                409,
                'This quiz is not available.'
            );

            abort_if(
                $quiz->available_from && now()->lt($quiz->available_from),
                409,
                'This quiz is not available yet.'
            );

            abort_if(
                $quiz->available_until && now()->gt($quiz->available_until),
                409,
                'The availability period for this quiz has ended.'
            );

            abort_if(
                !$quiz->questions()->exists(),
                409,
                'This quiz has no questions.'
            );

            // Finalize expired attempts before checking active attempts.
            $expiredAttempts = QuizAttempt::query()
                ->where('quiz_id', $quiz->id)
                ->where('user_id', $user->id)
                ->where('status', 'in_progress')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->lockForUpdate()
                ->get();

            foreach ($expiredAttempts as $expiredAttempt) {
                $this->calculateAndFinalize($expiredAttempt, true);
            }

            $hasActiveAttempt = QuizAttempt::query()
                ->where('quiz_id', $quiz->id)
                ->where('user_id', $user->id)
                ->where('status', 'in_progress')
                ->exists();

            abort_if(
                $hasActiveAttempt,
                409,
                'You already have an active attempt for this quiz.'
            );

            $attemptsCount = QuizAttempt::query()
                ->where('quiz_id', $quiz->id)
                ->where('user_id', $user->id)
                ->count();

            if (
                $quiz->max_attempts !== null &&
                $attemptsCount >= $quiz->max_attempts
            ) {
                abort(403, 'You have reached the maximum number of attempts.');
            }

            $attemptNumber = (int) QuizAttempt::query()
                ->where('quiz_id', $quiz->id)
                ->where('user_id', $user->id)
                ->max('attempt_number') + 1;

            $startedAt = now();

            $expiresAt = (clone $startedAt)
                ->addMinutes($quiz->duration_minutes);

            $totalPoints = $quiz->questions()->sum('points');

            $questionOrder = $quiz->questions()
            ->pluck('id')
            ->toArray();

            if ($quiz->shuffle_questions) {
            shuffle($questionOrder);
             }

            $attempt = QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'user_id' => $user->id,
                'attempt_number' => $attemptNumber,
                'status' => 'in_progress',
                'started_at' => $startedAt,
                'expires_at' => $expiresAt,
                'total_points' => $totalPoints,
                'question_order' => $questionOrder,
            ]);

            return $attempt->load([
                'quiz.questions.options',
                'answers.selectedOptions',
                'answers.attempt',
            ]);
        });
    }

    /**
     * Get an attempt belonging to the authenticated student.
     * Finalize it first if its time has expired.
     */
    public function getAttempt(
        QuizAttempt $attempt,
        User $user
    ): QuizAttempt {

        abort_unless(
            $attempt->user_id === $user->id,
            403,
            'You are not allowed to access this attempt.'
        );

        if (
            $attempt->status === 'in_progress' &&
            $attempt->expires_at &&
            now()->gte($attempt->expires_at)
        ) {
            $attempt = $this->submitAttempt($attempt, $user);
        }

        return $attempt->load([
            'quiz.questions.options',
            'answers.selectedOptions',
            'answers.attempt',
        ]);
    }

    /**
     * Save or update an answer.
     */
    public function saveAnswer(
        QuizAttempt $attempt,
        Question $question,
        User $user,
        array $data
    ): AttemptAnswer {

        $answer = DB::transaction(function () use (
            $attempt,
            $question,
            $user,
            $data
        ) {

            $attempt = QuizAttempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $attempt->user_id === $user->id,
                403,
                'You are not allowed to modify this attempt.'
            );

            abort_if(
                $attempt->status !== 'in_progress',
                409,
                'This attempt is no longer active.'
            );

            if (
                $attempt->expires_at &&
                now()->gte($attempt->expires_at)
            ) {
                $this->calculateAndFinalize($attempt, true);

                // Return null so the transaction commits the expiration.
                return null;
            }

            abort_unless(
                $question->quiz_id === $attempt->quiz_id,
                404,
                'This question does not belong to this quiz.'
            );

            $selectedOptionIds = array_values(
                array_unique($data['selected_option_ids'])
            );

            $validOptionsCount = Option::query()
                ->where('question_id', $question->id)
                ->whereIn('id', $selectedOptionIds)
                ->count();

            abort_if(
                $validOptionsCount !== count($selectedOptionIds),
                422,
                'One or more selected options are invalid.'
            );

            if (in_array($question->type, ['mcq', 'truefalse'])) {
                abort_unless(
                    count($selectedOptionIds) === 1,
                    422,
                    'This question requires exactly one selected option.'
                );
            }

            $answer = AttemptAnswer::firstOrCreate(
                [
                    'attempt_id' => $attempt->id,
                    'question_id' => $question->id,
                ],
                [
                    'points_awarded' => 0,
                ]
            );

            $answer->selectedOptions()->sync($selectedOptionIds);

            return $answer->load('selectedOptions');
        });

        abort_if(
            $answer === null,
            409,
            'The time limit for this attempt has expired.'
        );

        return $answer;
    }

    /**
     * Manually submit an attempt or finalize it if expired.
     */
    public function submitAttempt(
        QuizAttempt $attempt,
        User $user
    ): QuizAttempt {

        return DB::transaction(function () use ($attempt, $user) {

            $attempt = QuizAttempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $attempt->user_id === $user->id,
                403,
                'You are not allowed to submit this attempt.'
            );

            // Do not calculate the same attempt more than once.
            if ($attempt->status !== 'in_progress') {
                return $attempt->load([
                    'quiz.questions.options',
                    'answers.selectedOptions',
                    'answers.attempt',
                ]);
            }

            $isExpired = $attempt->expires_at &&
                now()->gte($attempt->expires_at);

            $this->calculateAndFinalize($attempt, (bool) $isExpired);

            return $attempt->fresh()->load([
                'quiz.questions.options',
                'answers.selectedOptions',
            ]);
        });
    }

    /**
     * Calculate the score and finalize an attempt.
     *
     * Multi-select questions require an exact match.
     * No partial marks are awarded.
     */
    private function calculateAndFinalize(
        QuizAttempt $attempt,
        bool $isExpired
    ): void {

        $quiz = $attempt->quiz()
            ->with('questions.options')
            ->firstOrFail();

        $answers = $attempt->answers()
            ->with('selectedOptions')
            ->get()
            ->keyBy('question_id');

        $score = 0.0;
        $totalPoints = 0.0;

        foreach ($quiz->questions as $question) {

            $questionPoints = (float) $question->points;
            $totalPoints += $questionPoints;

            $correctOptionIds = $question->options
                ->where('is_correct', true)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            $answer = $answers->get($question->id);

            $selectedOptionIds = $answer
                ? $answer->selectedOptions
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values()
                    ->all()
                : [];

            $earnedPoints = 0.0;

            if (
                !empty($selectedOptionIds) &&
                $selectedOptionIds === $correctOptionIds
            ) {
                $earnedPoints = $questionPoints;
                $score += $questionPoints;
            }

            if ($answer) {
                $answer->update([
                    'points_awarded' => $earnedPoints,
                ]);
            }
        }

        $percentage = $totalPoints > 0
            ? ($score / $totalPoints) * 100
            : 0;

        $isPassed = $percentage >= (float) $quiz->pass_percentage;

        $attempt->update([
            'status' => $isExpired ? 'expired' : 'submitted',
            'submitted_at' => now(),
            'score' => round($score, 2),
            'total_points' => round($totalPoints, 2),
            'percentage' => round($percentage, 2),
            'is_passed' => $isPassed,
        ]);
    }

    /**
     * Finalize all overdue attempts.
     *
     * If a user is supplied, only that user's attempts are processed.
     * Returns the number of attempts finalized.
     */
    public function expireOverdueAttempts(?User $user = null): int
    {
        $query = QuizAttempt::query()
            ->where('status', 'in_progress')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());

        if ($user) {
            $query->where('user_id', $user->id);
        }

        $attemptIds = $query->pluck('id');

        $processed = 0;

        foreach ($attemptIds as $attemptId) {

            $attempt = QuizAttempt::find($attemptId);

            if (!$attempt) {
                continue;
            }

            $this->submitAttempt($attempt, $attempt->user);

            $processed++;
        }

        return $processed;
    }
}
