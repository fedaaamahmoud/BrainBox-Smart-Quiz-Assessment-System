<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('quiz_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained()
                ->restrictOnDelete();

            $table->unsignedInteger('attempt_number');

            $table->enum('status', [
                'in_progress',
                'submitted',
                'expired'
            ])->default('in_progress');

            $table->timestamp('started_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('submitted_at')->nullable();

            $table->decimal('score', 10, 2)->default(0);
            $table->decimal('total_points', 10, 2)->default(0);
            $table->decimal('percentage', 5, 2)->default(0);

            $table->boolean('is_passed')->default(false);

            $table->timestamps();

            $table->unique([
                'user_id',
                'quiz_id',
                'attempt_number'
            ]);

            $table->index(['user_id', 'quiz_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};
