<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\TimetableEntryController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/timetable', [TimetableController::class, 'index']);

// 未ログインの人だけが使う画面（ログイン中に開いたら /entries へ）
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// ログイン中の人だけが使う画面（未ログインで開いたら /login へ）
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/entries', [TimetableEntryController::class, 'index']);
    Route::get('/entries/create', [TimetableEntryController::class, 'create']);
    Route::post('/entries', [TimetableEntryController::class, 'store']);
    // {entry} は TimetableEntry の id。見つからなければ 404（ルートモデルバインディング）
    Route::delete('/entries/{entry}', [TimetableEntryController::class, 'destroy']);

    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{course}', [CourseController::class, 'show']);
    Route::post('/courses/{course}/reviews', [ReviewController::class, 'store']);
    // 「気になる」の追加・解除（ユーザーはセッションから決めるので URL には入れない）
    Route::post('/courses/{course}/favorite', [FavoriteController::class, 'store']);
    Route::delete('/courses/{course}/favorite', [FavoriteController::class, 'destroy']);
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy']);
});
