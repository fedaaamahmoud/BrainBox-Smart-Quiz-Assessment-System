<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class QuizService
{
    public function paginateFor(User $user): LengthAwarePaginator
    {
        $query = Quiz::query()
            ->with('creator')
            ->withCount('questions')
            ->latest();

        if ($user->isStudent()) {
            $query->where('status', 'published');
        }

        return $query->paginate(15);
    }

    public function create(array $data, User $creator): Quiz
    {
        $data['created_by'] = $creator->id;
        $data['status'] = $data['status'] ?? 'draft';
        $data['shuffle_questions'] = $data['shuffle_questions'] ?? false;

        return DB::transaction(function () use ($data) {
            $quiz = Quiz::create($data);

            return $quiz->load('creator')
                ->loadCount('questions');
        });
    }

    public function update(Quiz $quiz, array $data): Quiz
    {
        return DB::transaction(function () use ($quiz, $data) {
            $quiz->update($data);

            return $quiz->refresh()
                ->load('creator')
                ->loadCount('questions');
        });
    }

    public function delete(Quiz $quiz): bool
    {
        return DB::transaction(function () use ($quiz) {
            $lockedQuiz = Quiz::query()
                ->whereKey($quiz->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedQuiz->attempts()->exists()) {
                return false;
            }

            $lockedQuiz->delete();

            return true;
        });
    }
}
