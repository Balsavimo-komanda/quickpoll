<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PollController;

// Authentication.
Auth::routes();

//Index (the form to enter a poll code manually)
Route::get('/', [PollController::class, 'index'])->name('polls.join.form');

// Home page.
Route::get('/home', [HomeController::class, 'home'])->name('home');

// Process the join code submission.
// Max 10 join attempts per minute per IP.
Route::post('/join', [PollController::class, 'join'])->name('polls.join')->middleware('throttle:10,1');

// Direct join via URL code parameter.
Route::get('/join/{code}', [PollController::class, 'joinByCode'])->name('polls.join.code');

// Show the form to create a new poll.
Route::get('/polls/create', [PollController::class, 'create'])->name('polls.create')->middleware('auth');

// Store the newly created poll.
// Max 5 create poll attempts per minute per IP.
Route::post('/polls', [PollController::class, 'store'])->name('polls.store')->middleware(['auth', 'throttle:5,1']);

// View a specific poll.
Route::get('/polls/{poll}', [PollController::class, 'show'])->name('polls.show');

// View results for a specific poll.
Route::get('/polls/{poll}/results', [PollController::class, 'results'])->name('polls.results');

// Submit a vote for a poll.
// Max 5 vote attempts per minute per IP.
Route::post('/polls/{poll}/vote', [PollController::class, 'vote'])->name('polls.vote')->middleware('throttle:5,1');

// Poll deletion.
Route::delete('/polls/{poll}', [PollController::class, 'destroy'])->middleware('auth')->name('polls.destroy');
