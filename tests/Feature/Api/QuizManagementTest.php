<?php

namespace Tests\Feature\Api;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();

        $admin->forceFill([
            'role' => 'admin',
        ])->save();

        return $admin;
    }

    private function createStudent(): User
    {
        $student = User::factory()->create();

        $student->forceFill([
            'role' => 'student',
        ])->save();

        return $student;
    }

    private function createQuiz(
        User $admin,
        array $attributes = []
    ): Quiz {
        return Quiz::create(array_merge([
            'created_by' => $admin->id,
            'title' => 'Laravel Fundamentals',
            'description' => 'Laravel quiz description.',
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'pass_percentage' => 60,
            'status' => 'published',
            'shuffle_questions' => false,
        ], $attributes));
    }

    public function test_admin_can_create_a_quiz(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->postJson('/api/quizzes', [
            'title' => 'PHP Advanced Quiz',
            'description' => 'Advanced PHP questions.',
            'duration_minutes' => 45,
            'max_attempts' => 3,
            'pass_percentage' => 70,
            'status' => 'draft',
            'shuffle_questions' => true,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'PHP Advanced Quiz')
            ->assertJsonPath('data.status', 'draft');

        $this->assertDatabaseHas('quizzes', [
            'title' => 'PHP Advanced Quiz',
            'created_by' => $admin->id,
        ]);
    }

    public function test_student_cannot_create_a_quiz(): void
    {
        $student = $this->createStudent();

        $response = $this->actingAs($student)->postJson('/api/quizzes', [
            'title' => 'Unauthorized Quiz',
            'duration_minutes' => 30,
            'pass_percentage' => 60,
        ]);

        $response->assertForbidden();
    }

    public function test_admin_can_view_all_quizzes(): void
    {
        $admin = $this->createAdmin();

        $this->createQuiz($admin, [
            'title' => 'Draft Quiz',
            'status' => 'draft',
        ]);

        $this->createQuiz($admin, [
            'title' => 'Published Quiz',
            'status' => 'published',
        ]);

        $response = $this->actingAs($admin)
            ->getJson('/api/quizzes');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_student_can_only_view_published_quizzes(): void
    {
        $admin = $this->createAdmin();

        $student = $this->createStudent();

        $this->createQuiz($admin, [
            'title' => 'Draft Quiz',
            'status' => 'draft',
        ]);

        $this->createQuiz($admin, [
            'title' => 'Published Quiz',
            'status' => 'published',
        ]);

        $response = $this->actingAs($student)
            ->getJson('/api/quizzes');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Published Quiz');
    }

    public function test_student_cannot_view_a_draft_quiz(): void
    {
        $admin = $this->createAdmin();

        $student = $this->createStudent();

        $quiz = $this->createQuiz($admin, [
            'status' => 'draft',
        ]);

        $response = $this->actingAs($student)
            ->getJson("/api/quizzes/{$quiz->id}");

        $response->assertForbidden();
    }

    public function test_admin_can_update_a_quiz(): void
    {
        $admin = $this->createAdmin();

        $quiz = $this->createQuiz($admin);

        $response = $this->actingAs($admin)
            ->putJson("/api/quizzes/{$quiz->id}", [
                'title' => 'Updated Quiz Title',
                'status' => 'published',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.title', 'Updated Quiz Title');

        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'title' => 'Updated Quiz Title',
        ]);
    }

    public function test_student_cannot_update_a_quiz(): void
    {
        $admin = $this->createAdmin();

        $student = $this->createStudent();

        $quiz = $this->createQuiz($admin);

        $response = $this->actingAs($student)
            ->putJson("/api/quizzes/{$quiz->id}", [
                'title' => 'Unauthorized Update',
            ]);

        $response->assertForbidden();
    }

    public function test_admin_can_delete_a_quiz_without_attempts(): void
    {
        $admin = $this->createAdmin();

        $quiz = $this->createQuiz($admin);

        $response = $this->actingAs($admin)
            ->deleteJson("/api/quizzes/{$quiz->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('quizzes', [
            'id' => $quiz->id,
        ]);
    }

    public function test_invalid_quiz_data_is_rejected(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->postJson('/api/quizzes', [
                'title' => '',
                'duration_minutes' => 0,
                'pass_percentage' => 150,
                'status' => 'invalid-status',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'title',
                'duration_minutes',
                'pass_percentage',
                'status',
            ]);
    }

    public function test_guest_cannot_access_quiz_routes(): void
    {
        $response = $this->getJson('/api/quizzes');

        $response->assertUnauthorized();
    }
}