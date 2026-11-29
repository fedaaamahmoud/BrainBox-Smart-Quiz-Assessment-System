
<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\AttemptController;
use App\Http\Controllers\Api\DashboardController;

/*
|--------------------------------------------------------------------------
| Public Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->name('auth.')->group(function () {

    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login');

});

/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/auth/logout', [AuthController::class, 'logout'])
        ->name('auth.logout');

    Route::get('/auth/me', [AuthController::class, 'me'])
        ->name('auth.me');

    /*
    |--------------------------------------------------------------------------
    | Admin Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::get('/dashboard', [DashboardController::class, 'admin'])
            ->name('dashboard');
        });

    /*
    |--------------------------------------------------------------------------
    | Student Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:student')
        ->prefix('student')
        ->name('student.')
        ->group(function () {

            Route::get('/dashboard', [DashboardController::class, 'student'])
                ->name('dashboard');

        });

    /*
    |--------------------------------------------------------------------------
    | Quiz Management Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth:sanctum')
    ->prefix('quizzes')
    ->name('quizzes.')
    ->group(function () {

        // Admin and Student
        Route::get('/', [QuizController::class, 'index'])
            ->name('index');

        Route::get('/{quiz}', [QuizController::class, 'show'])
            ->name('show');

        // Admin only
        Route::middleware('role:admin')->group(function () {

            Route::post('/', [QuizController::class, 'store'])
                ->name('store');

            Route::put('/{quiz}', [QuizController::class, 'update'])
                ->name('update');

            Route::patch('/{quiz}', [QuizController::class, 'update']);

            Route::delete('/{quiz}', [QuizController::class, 'destroy'])
                ->name('destroy');
        });
    });


    /*
    |--------------------------------------------------------------------------
    | Question & Options Management Routes
    |--------------------------------------------------------------------------
   */

    Route::middleware(['auth:sanctum', 'role:admin'])
    ->prefix('quizzes/{quiz}/questions')
    ->name('quizzes.questions.')
    ->scopeBindings()
    ->group(function () {

        Route::get('/', [QuestionController::class, 'index'])
            ->name('index');

        Route::post('/', [QuestionController::class, 'store'])
            ->name('store');

        Route::get('/{question}', [QuestionController::class, 'show'])
            ->name('show');

        Route::put('/{question}', [QuestionController::class, 'update'])
            ->name('update');

        Route::patch('/{question}', [QuestionController::class, 'update']);

        Route::delete('/{question}', [QuestionController::class, 'destroy'])
            ->name('destroy');
    });



    /*
    |--------------------------------------------------------------------------
    | Quiz Attempt Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:student')->group(function () {

        // Start a quiz attempt.
        Route::post(
            '/quizzes/{quiz}/attempts',
            [AttemptController::class, 'start']
        )->name('quizzes.attempts.start');

        // Get a specific attempt.
        Route::get(
            '/attempts/{attempt}',
            [AttemptController::class, 'show']
        )->name('attempts.show');

        // Save or update an answer.
        Route::put(
            '/attempts/{attempt}/answers/{question}',
            [AttemptController::class, 'saveAnswer']
        )->name('attempts.answers.save');

        // Student attempt history.
        Route::get(
            '/student/attempts',
            [AttemptController::class, 'history']
        )->name('student.attempts.history');


        Route::post(
           '/attempts/{attempt}/submit',
           [AttemptController::class, 'submit']
        )->name('attempts.submit');

    });


});

