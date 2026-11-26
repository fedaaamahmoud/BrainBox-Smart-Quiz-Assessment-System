<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;

class QuestionPolicy
{
    public function viewAny(User $user, Quiz $quiz): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Question $question): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user, Quiz $quiz): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Question $question): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Question $question): bool
    {
        return $user->isAdmin();
    }
}