<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        // with('entries') で、各授業を指している時間割の行をまとめて取る（N+1 を防ぐ）
        // ただし取るのはログイン中のユーザーの行だけ。他の人が登録していても「登録済み」にしない
        $userId = $request->user()->id;

        $courses = Course::with(['entries' => fn ($query) => $query->where('user_id', $userId)])
            ->orderBy('day')
            ->orderBy('period')
            ->orderBy('id')
            ->get();

        return view('courses.index', ['courses' => $courses]);
    }
}
