<?php

namespace Tests\Feature\Api;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionManagementTest extends TestCase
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

    private function createQuiz(User $admin): Quiz
    {
        return Quiz::create([
            'created_by' => $admin->id,
            'title' => 'Laravel Fundamentals',
            'description' => 'Laravel quiz.',
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'pass_percentage' => 60,
            'status' => 'draft',
            'shuffle_questions' => false,
        ]);
    }

    private function validQuestionData(array $overrides = []): array
    {
        return array_merge([
            'question_text' => 'What is Laravel?',
            'type' => 'mcq',
            'points' => 2,
            'position' => 1,
            'explanation' => 'Laravel is a PHP framework.',

            'options' => [
                [
                    'option_text' => 'PHP Framework',
                    'is_correct' => true,
                    'position' => 1,
                ],
                [
                    'option_text' => 'JavaScript Framework',
                    'is_correct' => false,
                    'position' => 2,
                ],
                [
                    'option_text' => 'Database',
                    'is_correct' => false,
                    'position' => 3,
                ],
            ],
        ], $overrides);
    }

    private function createQuestion(Quiz $quiz): Question
    {
        $data = $this->validQuestionData();

        $options = $data['options'];

        unset($data['options']);

        $question = $quiz->questions()->create($data);

        $question->options()->createMany($options);

        return $question;
    }

    public function test_admin_can_create_question_with_options(): void
    {
        $admin = $this->createAdmin();

        $quiz = $this->createQuiz($admin);

        $response = $this->actingAs($admin)->postJson(
            "/api/quizzes/{$quiz->id}/questions",
            $this->validQuestionData()
        );

        $response->assertCreated()
            ->assertJsonPath('data.type', 'mcq')
            ->assertJsonPath('data.question_text', 'What is Laravel?')
            ->assertJsonCount(3, 'data.options');

        $this->assertDatabaseHas('questions', [
            'quiz_id' => $quiz->id,
            'question_text' => 'What is Laravel?',
        ]);

        $this->assertDatabaseCount('options', 3);
    }

    public function test_student_cannot_create_question(): void
    {
        $admin = $this->createAdmin();

        $student = $this->createStudent();

        $quiz = $this->createQuiz($admin);

        $response = $this->actingAs($student)->postJson(
            "/api/quizzes/{$quiz->id}/questions",
            $this->validQuestionData()
        );

        $response->assertForbidden();
    }

    public function test_admin_can_list_quiz_questions(): void
    {
        $admin = $this->createAdmin();

        $quiz = $this->createQuiz($admin);

        $this->createQuestion($quiz);

        $response = $this->actingAs($admin)
            ->getJson("/api/quizzes/{$quiz->id}/questions");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(3, 'data.0.options');
    }

    public function test_admin_can_view_single_question(): void
    {
        $admin = $this->createAdmin();

        $quiz = $this->createQuiz($admin);

        $question = $this->createQuestion($quiz);

        $response = $this->actingAs($admin)
            ->getJson(
                "/api/quizzes/{$quiz->id}/questions/{$question->id}"
            );

        $response->assertOk()
            ->assertJsonPath('data.id', $question->id)
            ->assertJsonCount(3, 'data.options');
    }

    public function test_admin_can_update_question_and_replace_options(): void
    {
        $admin = $this->createAdmin();

        $quiz = $this->createQuiz($admin);

        $question = $this->createQuestion($quiz);

        $response = $this->actingAs($admin)->putJson(
            "/api/quizzes/{$quiz->id}/questions/{$question->id}",
            [
                'question_text' => 'Updated question?',
                'options' => [
                    [
                        'option_text' => 'Correct answer',
                        'is_correct' => true,
                        'position' => 1,
                    ],
                    [
                        'option_text' => 'Wrong answer',
                        'is_correct' => false,
                        'position' => 2,
                    ],
                ],
            ]
        );

        $response->assertOk()
            ->assertJsonPath('data.question_text', 'Updated question?')
            ->assertJsonCount(2, 'data.options');

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'question_text' => 'Updated question?',
        ]);

        $this->assertDatabaseCount('options', 2);
    }

    public function test_admin_can_delete_question(): void
    {
        $admin = $this->createAdmin();

        $quiz = $this->createQuiz($admin);

        $question = $this->createQuestion($quiz);

        $response = $this->actingAs($admin)
            ->deleteJson(
                "/api/quizzes/{$quiz->id}/questions/{$question->id}"
            );

        $response->assertOk();

        $this->assertDatabaseMissing('questions', [
            'id' => $question->id,
        ]);

        $this->assertDatabaseMissing('options', [
            'question_id' => $question->id,
        ]);
    }

    public function test_mcq_requires_exactly_one_correct_option(): void
    {
        $admin = $this->createAdmin();

        $quiz = $this->createQuiz($admin);

        $data = $this->validQuestionData();

        $data['options'][0]['is_correct'] = false;

        $response = $this->actingAs($admin)->postJson(
            "/api/quizzes/{$quiz->id}/questions",
            $data
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('options');

        $this->assertDatabaseCount('questions', 0);
    }

    public function test_truefalse_requires_exactly_two_options(): void
    {
        $admin = $this->createAdmin();

        $quiz = $this->createQuiz($admin);

        $data = $this->validQuestionData([
            'type' => 'truefalse',
        ]);

        $response = $this->actingAs($admin)->postJson(
            "/api/quizzes/{$quiz->id}/questions",
            $data
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('options');
    }

    public function test_multiselect_requires_at_least_two_correct_options(): void
    {
        $admin = $this->createAdmin();

        $quiz = $this->createQuiz($admin);

        $data = $this->validQuestionData([
            'type' => 'multiselect',
        ]);

        $response = $this->actingAs($admin)->postJson(
            "/api/quizzes/{$quiz->id}/questions",
            $data
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('options');
    }

    public function test_guest_cannot_access_question_routes(): void
    {
        $admin = $this->createAdmin();

        $quiz = $this->createQuiz($admin);

        $response = $this->getJson(
            "/api/quizzes/{$quiz->id}/questions"
        );

        $response->assertUnauthorized();
    }

    public function test_question_must_belong_to_the_requested_quiz(): void
    {
        $admin = $this->createAdmin();

        $firstQuiz = $this->createQuiz($admin);

        $secondQuiz = Quiz::create([
            'created_by' => $admin->id,
            'title' => 'Another Quiz',
            'description' => 'Another description.',
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'pass_percentage' => 60,
            'status' => 'draft',
            'shuffle_questions' => false,
        ]);

        $question = $this->createQuestion($secondQuiz);

        $response = $this->actingAs($admin)->getJson(
            "/api/quizzes/{$firstQuiz->id}/questions/{$question->id}"
        );

        $response->assertNotFound();
    }
}