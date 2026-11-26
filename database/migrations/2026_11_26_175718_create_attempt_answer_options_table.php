<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempt_answer_options', function (Blueprint $table) {
            $table->foreignId('attempt_answer_id')
                ->constrained('attempt_answers')
                ->restrictOnDelete();

            $table->foreignId('option_id')
                ->constrained('options')
                ->restrictOnDelete();

            $table->timestamps();

            $table->primary([
                'attempt_answer_id',
                'option_id'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_answer_options');
    }
};
