<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\EntryApprovalController;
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
    // 履修の申請（W10 から「登録」ではなく「申請」。承認されるまで受講者にはならない）
    Route::post('/entries', [TimetableEntryController::class, 'store']);
    // {entry} は TimetableEntry の id。見つからなければ 404（ルートモデルバインディング）
    // 取り消せるのは本人の「申請中」の行だけ（TimetableEntryPolicy::delete）
    Route::delete('/entries/{entry}', [TimetableEntryController::class, 'destroy']);

    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/{course}', [CourseController::class, 'show']);
    Route::post('/courses/{course}/reviews', [ReviewController::class, 'store']);
    // 「気になる」の追加・解除（ユーザーはセッションから決めるので URL には入れない）
    Route::post('/courses/{course}/favorite', [FavoriteController::class, 'store']);
    Route::delete('/courses/{course}/favorite', [FavoriteController::class, 'destroy']);
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy']);
});

// 【W10】管理者だけが使う画面（/admin から始まるものはすべてここに入れる）
// auth：未ログインなら /login へ。can:admin：ログインしていても管理者でなければ 403
// まとまりごとに守るので、/admin のルートを足しても守り忘れが起きにくい
Route::middleware(['auth', 'can:admin'])->prefix('admin')->group(function () {
    Route::get('/entries', [EntryApprovalController::class, 'index']);
    Route::patch('/entries/{entry}/approve', [EntryApprovalController::class, 'approve']);
    Route::patch('/entries/{entry}/reject', [EntryApprovalController::class, 'reject']);
    // 【W11】授業のお知らせを出す（保存して、履修している学生にメールを送る）
    // /admin のまとまりに入れるので、学生が送っても can:admin で 403 になる
    Route::post('/courses/{course}/announcements', [AnnouncementController::class, 'store']);
});
