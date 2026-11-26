<?php

namespace Tests\Feature\Api;

use App\Http\Resources\OptionResource;
use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\QuestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ServiceLayerSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function createStudent(): User
    {
        $student = User::factory()->create();
        $student->forceFill(['role' => 'student'])->save();

        return $student;
    }

    private function createQuiz(User $admin): Quiz
    {
        return Quiz::create([
            'created_by' => $admin->id,
            'title' => 'Security Test Quiz',
            'description' => 'Quiz for service layer tests.',
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'pass_percentage' => 60,
            'status' => 'published',
            'shuffle_questions' => false,
        ]);
    }

    private function createQuestion(Quiz $quiz): Question
    {
        $question = $quiz->questions()->create([
            'question_text' => 'What is Laravel?',
            'type' => 'mcq',
            'points' => 2,
            'position' => 1,
            'explanation' => 'Laravel is a PHP framework.',
        ]);

        $question->options()->createMany([
            [
                'option_text' => 'PHP Framework',
                'is_correct' => true,
                'position' => 1,
            ],
            [
                'option_text' => 'Database',
                'is_correct' => false,
                'position' => 2,
            ],
        ]);

        return $question;
    }

    private function createAttempt(Quiz $quiz, User $student): QuizAttempt
    {
        return QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $student->id,
            'attempt_number' => 1,
            'status' => 'in_progress',
            'started_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    public function test_quiz_cannot_be_deleted_after_an_attempt_exists(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();

        $quiz = $this->createQuiz($admin);

        $this->createAttempt($quiz, $student);

        $response = $this->actingAs($admin)
            ->deleteJson("/api/quizzes/{$quiz->id}");

        $response->assertStatus(409);

        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
        ]);
    }

    public function test_question_cannot_be_created_after_an_attempt_exists(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();

        $quiz = $this->createQuiz($admin);

        $this->createAttempt($quiz, $student);

        $response = $this->actingAs($admin)->postJson(
            "/api/quizzes/{$quiz->id}/questions",
            [
                'question_text' => 'New question?',
                'type' => 'mcq',
                'points' => 2,
                'position' => 1,
                'options' => [
                    [
                        'option_text' => 'Correct',
                        'is_correct' => true,
                        'position' => 1,
                    ],
                    [
                        'option_text' => 'Incorrect',
                        'is_correct' => false,
                        'position' => 2,
                    ],
                ],
            ]
        );

        $response->assertStatus(409);

        $this->assertDatabaseCount('questions', 0);
    }

    public function test_question_cannot_be_updated_after_an_attempt_exists(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();

        $quiz = $this->createQuiz($admin);
        $question = $this->createQuestion($quiz);

        $this->createAttempt($quiz, $student);

        $response = $this->actingAs($admin)->putJson(
            "/api/quizzes/{$quiz->id}/questions/{$question->id}",
            [
                'question_text' => 'Updated question?',
            ]
        );

        $response->assertStatus(409);

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'question_text' => 'What is Laravel?',
        ]);
    }

    public function test_question_cannot_be_deleted_after_an_attempt_exists(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();

        $quiz = $this->createQuiz($admin);
        $question = $this->createQuestion($quiz);

        $this->createAttempt($quiz, $student);

        $response = $this->actingAs($admin)->deleteJson(
            "/api/quizzes/{$quiz->id}/questions/{$question->id}"
        );

        $response->assertStatus(409);

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
        ]);
    }

    public function test_student_cannot_see_correct_answer_flag_in_option_resource(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();

        $quiz = $this->createQuiz($admin);
        $question = $this->createQuestion($quiz);

        $option = $question->options()->firstOrFail();

        $request = Request::create('/api/student/test', 'GET');
        $request->setUserResolver(fn () => $student);

        $data = (new OptionResource($option))->resolve($request);

        $this->assertArrayNotHasKey('is_correct', $data);
    }

    public function test_admin_can_see_correct_answer_flag_in_option_resource(): void
    {
        $admin = $this->createAdmin();

        $quiz = $this->createQuiz($admin);
        $question = $this->createQuestion($quiz);

        $option = $question->options()->firstOrFail();

        $request = Request::create('/api/admin/test', 'GET');
        $request->setUserResolver(fn () => $admin);

        $data = (new OptionResource($option))->resolve($request);

        $this->assertArrayHasKey('is_correct', $data);
        $this->assertTrue($data['is_correct']);
    }
}
