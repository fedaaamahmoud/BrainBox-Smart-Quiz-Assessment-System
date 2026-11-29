<?php

namespace Tests\Feature\Api;

use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Illuminate\Support\Carbon;

class AttemptScoringTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Quiz $quiz;

    private Question $question;

    private Option $correctOption;

    private Option $wrongOption;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create();

        $this->student->forceFill([
            'role' => 'student',
        ])->save();

        $this->quiz = Quiz::create([
            'created_by' => $this->student->id,
            'title' => 'BrainBox Test Quiz',
            'description' => 'Quiz used for automated testing.',
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'pass_percentage' => 60,
            'status' => 'published',
            'shuffle_questions' => false,
        ]);

        $this->question = Question::create([
            'quiz_id' => $this->quiz->id,
            'question_text' => 'What is 2 + 2?',
            'type' => 'mcq',
            'points' => 5,
            'position' => 1,
        ]);

        $this->correctOption = Option::create([
            'question_id' => $this->question->id,
            'option_text' => '4',
            'is_correct' => true,
            'position' => 1,
        ]);

        $this->wrongOption = Option::create([
            'question_id' => $this->question->id,
            'option_text' => '5',
            'is_correct' => false,
            'position' => 2,
        ]);

        Sanctum::actingAs($this->student);
    }

    public function test_student_can_start_an_attempt(): void
    {
        $response = $this->postJson(
            "/api/quizzes/{$this->quiz->id}/attempts"
        );

        $response->assertCreated()
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.attempt_number', 1)
            ->assertJsonMissingPath('data.result');

        $this->assertDatabaseHas('quiz_attempts', [
            'quiz_id' => $this->quiz->id,
            'user_id' => $this->student->id,
            'attempt_number' => 1,
            'status' => 'in_progress',
        ]);
    }

    public function test_correct_answer_receives_full_points(): void
    {
        $attempt = $this->createAttempt();

        $this->putJson(
            "/api/attempts/{$attempt->id}/answers/{$this->question->id}",
            [
                'selected_option_ids' => [
                    $this->correctOption->id,
                ],
            ]
        )->assertOk();

        $response = $this->postJson(
            "/api/attempts/{$attempt->id}/submit"
        );

        $response->assertOk()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.result.is_passed', true);

        $this->assertEquals(
            5,
            (float) $response->json('data.result.score')
        );

        $this->assertEquals(
            100,
            (float) $response->json('data.result.percentage')
        );
    }

    public function test_wrong_answer_receives_zero_points(): void
    {
        $attempt = $this->createAttempt();

        $this->putJson(
            "/api/attempts/{$attempt->id}/answers/{$this->question->id}",
            [
                'selected_option_ids' => [
                    $this->wrongOption->id,
                ],
            ]
        )->assertOk();

        $response = $this->postJson(
            "/api/attempts/{$attempt->id}/submit"
        );

        $response->assertOk()
            ->assertJsonPath('data.result.is_passed', false);

        $this->assertEquals(
            0,
            (float) $response->json('data.result.score')
        );
    }

    public function test_student_cannot_submit_another_students_attempt(): void
    {
        $attempt = $this->createAttempt();

        $anotherStudent = User::factory()->create();

        $anotherStudent->forceFill([
            'role' => 'student',
        ])->save();

        Sanctum::actingAs($anotherStudent);

        $this->postJson(
            "/api/attempts/{$attempt->id}/submit"
        )->assertForbidden();
    }

    public function test_student_cannot_answer_question_from_another_quiz(): void
    {
        $attempt = $this->createAttempt();

        $anotherQuestion = Question::create([
            'quiz_id' => $this->createAnotherQuiz()->id,
            'question_text' => 'Another question?',
            'type' => 'mcq',
            'points' => 5,
            'position' => 1,
        ]);

        $this->putJson(
            "/api/attempts/{$attempt->id}/answers/{$anotherQuestion->id}",
            [
                'selected_option_ids' => [
                    $this->correctOption->id,
                ],
            ]
        )->assertNotFound();
    }

    public function test_student_cannot_modify_answer_after_submission(): void
    {
        $attempt = $this->createAttempt();

        $this->postJson(
            "/api/attempts/{$attempt->id}/submit"
        )->assertOk();

        $this->putJson(
            "/api/attempts/{$attempt->id}/answers/{$this->question->id}",
            [
                'selected_option_ids' => [
                    $this->correctOption->id,
                ],
            ]
        )->assertStatus(409);
    }

    public function test_student_cannot_exceed_maximum_attempts(): void
    {
        $this->quiz->update([
            'max_attempts' => 1,
        ]);

        $attempt = $this->createAttempt();

        $this->postJson(
            "/api/attempts/{$attempt->id}/submit"
        )->assertOk();

        $this->postJson(
            "/api/quizzes/{$this->quiz->id}/attempts"
        )->assertForbidden();
    }
    

    public function test_expired_attempt_is_finalized_when_student_opens_it(): void
   {
    $attempt = $this->createAttempt();

    // Move the application clock beyond the attempt deadline.
    Carbon::setTestNow(now()->addMinutes(31));

    $response = $this->getJson(
        "/api/attempts/{$attempt->id}"
    );

    $response->assertOk()
        ->assertJsonPath('data.status', 'expired')
        ->assertJsonStructure([
            'data' => [
                'result' => [
                    'score',
                    'total_points',
                    'percentage',
                    'is_passed',
                ],
            ],
        ]);

    $this->assertDatabaseHas('quiz_attempts', [
        'id' => $attempt->id,
        'status' => 'expired',
    ]);

    Carbon::setTestNow();
    }


    public function test_question_order_is_saved_and_remains_stable(): void
    {
    $this->quiz->update([
        'shuffle_questions' => true,
    ]);

    $secondQuestion = Question::create([
        'quiz_id' => $this->quiz->id,
        'question_text' => 'What is 3 + 3?',
        'type' => 'mcq',
        'points' => 5,
        'position' => 2,
    ]);

    $attempt = $this->createAttempt();

    $savedOrder = $attempt->question_order;

    $this->assertCount(2, $savedOrder);

    $this->assertEqualsCanonicalizing(
        [$this->question->id, $secondQuestion->id],
        $savedOrder
    );

    $firstResponse = $this->getJson(
        "/api/attempts/{$attempt->id}"
    )->assertOk();

    $firstOrder = array_column(
        $firstResponse->json('data.questions'),
        'id'
    );

    $secondResponse = $this->getJson(
        "/api/attempts/{$attempt->id}"
    )->assertOk();

    $secondOrder = array_column(
        $secondResponse->json('data.questions'),
        'id'
    );

    $this->assertSame($savedOrder, $firstOrder);
    $this->assertSame($firstOrder, $secondOrder);
   }


    private function createAttempt(): QuizAttempt
    {
        $response = $this->postJson(
            "/api/quizzes/{$this->quiz->id}/attempts"
        );

        $response->assertCreated();

        return QuizAttempt::findOrFail(
            $response->json('data.id')
        );
    }

    private function createAnotherQuiz(): Quiz
    {
        return Quiz::create([
            'created_by' => $this->student->id,
            'title' => 'Another Quiz',
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'pass_percentage' => 60,
            'status' => 'published',
            'shuffle_questions' => false,
        ]);
    }
}
