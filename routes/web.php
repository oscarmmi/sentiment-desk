<?php

use App\Http\Controllers\CommentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CommentController::class, 'index'])->name('home');
Route::post('/comments/{comment}/score', [CommentController::class, 'score'])->name('comments.score');
