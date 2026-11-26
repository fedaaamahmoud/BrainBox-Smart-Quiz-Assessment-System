<?php

namespace App\Policies;

use App\Models\Quiz;
use App\Models\User;

class QuizPolicy
{
    /**
     * Determine whether the user can view any quizzes.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStudent();
    }

    /**
     * Determine whether the user can view a quiz.
     */
    public function view(User $user, Quiz $quiz): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isStudent()
            && $quiz->status === 'published';
    }

    /**
     * Determine whether the user can create quizzes.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update a quiz.
     */
    public function update(User $user, Quiz $quiz): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete a quiz.
     */
    public function delete(User $user, Quiz $quiz): bool
    {
        return $user->isAdmin();
    }
}