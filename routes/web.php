<?php

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request): RedirectResponse {
    return $request->user() !== null
        ? to_route('dashboard')
        : to_route('login');
})->name('home');

require __DIR__.'/budget.php';
require __DIR__.'/settings.php';
