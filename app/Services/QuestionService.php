<?php

namespace App\Services;

use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class QuestionService
{
    public function paginateForQuiz(Quiz $quiz): LengthAwarePaginator
    {
        return $quiz->questions()
            ->with('options')
            ->paginate(15);
    }

    public function create(Quiz $quiz, array $data): ?Question
    {
        return DB::transaction(function () use ($quiz, $data) {
            $lockedQuiz = Quiz::query()
                ->whereKey($quiz->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedQuiz->attempts()->exists()) {
                return null;
            }

            $options = $data['options'];
            unset($data['options']);

            $question = $lockedQuiz->questions()->create($data);

            $question->options()->createMany($options);

            return $question->load('options');
        });
    }

    public function update(
        Quiz $quiz,
        Question $question,
        array $data
    ): bool {
        return DB::transaction(function () use (
            $quiz,
            $question,
            $data
        ) {
            $lockedQuiz = Quiz::query()
                ->whereKey($quiz->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedQuiz->attempts()->exists()) {
                return false;
            }

            $optionsWereSent = array_key_exists('options', $data);
            $options = $data['options'] ?? [];

            unset($data['options']);

            $question->update($data);

            if ($optionsWereSent) {
                $question->options()->delete();
                $question->options()->createMany($options);
            }

            return true;
        });
    }

    public function delete(Quiz $quiz, Question $question): bool
    {
        return DB::transaction(function () use (
            $quiz,
            $question
        ) {
            $lockedQuiz = Quiz::query()
                ->whereKey($quiz->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedQuiz->attempts()->exists() ||
                $question->attemptAnswers()->exists()
            ) {
                return false;
            }

            $question->options()->delete();
            $question->delete();

            return true;
        });
    }
}
