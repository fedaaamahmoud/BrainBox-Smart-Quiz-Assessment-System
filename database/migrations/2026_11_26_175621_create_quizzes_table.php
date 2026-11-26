<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('title');
            $table->text('description')->nullable();

            $table->unsignedInteger('duration_minutes')->nullable();
            $table->unsignedInteger('max_attempts')->nullable();

            $table->decimal('pass_percentage', 5, 2)->default(50.00);

            $table->enum('status', [
                'draft',
                'published',
                'archived'
            ])->default('draft');

            $table->timestamp('available_from')->nullable();
            $table->timestamp('available_until')->nullable();

            $table->boolean('shuffle_questions')->default(false);

            $table->timestamps();

            $table->index(['status', 'available_from', 'available_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quizzes');
    }
};
