<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'brainbox')->name('home');

Route::view('/{any}', 'brainbox')
    ->where('any', '^(?!api).*$');