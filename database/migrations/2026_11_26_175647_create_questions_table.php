<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('quiz_id')
                ->constrained()
                ->restrictOnDelete();

            $table->text('question_text');

            $table->enum('type', [
                'mcq',
                'truefalse',
                'multiselect'
            ]);

            $table->decimal('points', 8, 2)->default(1.00);

            $table->unsignedInteger('position');

            $table->text('explanation')->nullable();

            $table->timestamps();

            $table->unique(['quiz_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
