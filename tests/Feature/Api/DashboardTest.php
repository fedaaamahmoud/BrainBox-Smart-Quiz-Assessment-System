<?php

namespace Tests\Feature\Api;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $student;

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();

        $this->admin->forceFill([
            'role' => 'admin',
        ])->save();

        $this->student = User::factory()->create();

        $this->student->forceFill([
            'role' => 'student',
        ])->save();

        $this->quiz = Quiz::create([
            'created_by' => $this->admin->id,
            'title' => 'Dashboard Test Quiz',
            'description' => 'Quiz for dashboard testing.',
            'duration_minutes' => 30,
            'max_attempts' => 2,
            'pass_percentage' => 60,
            'status' => 'published',
            'shuffle_questions' => false,
        ]);
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/admin/dashboard');

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'data' => [
                    'statistics' => [
                        'users',
                        'quizzes',
                        'questions',
                        'attempts',
                    ],
                    'recent_quizzes',
                    'recent_attempts',
                ],
            ]);

        $response->assertJsonPath(
            'data.statistics.quizzes.total',
            1
        );
    }

    public function test_student_cannot_access_admin_dashboard(): void
    {
        Sanctum::actingAs($this->student);

        $this->getJson('/api/admin/dashboard')
            ->assertForbidden();
    }

    public function test_student_can_access_student_dashboard(): void
    {
        Sanctum::actingAs($this->student);

        $response = $this->getJson('/api/student/dashboard');

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'data' => [
                    'statistics' => [
                        'attempts',
                        'quizzes',
                    ],
                    'active_attempts',
                    'recent_attempts',
                    'available_quizzes',
                ],
            ]);

        $response->assertJsonPath(
            'data.statistics.quizzes.available',
            1
        );
    }

    public function test_admin_cannot_access_student_dashboard(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/student/dashboard')
            ->assertForbidden();
    }
}

