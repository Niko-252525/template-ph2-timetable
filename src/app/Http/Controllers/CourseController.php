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

        // 検索キーワード（/courses?q=...）。前後の空白は取り除く
        // ?q[]=... のように配列で送られてきたら、文字列ではないので検索しない
        $q = $request->query('q');
        $keyword = is_string($q) ? trim($q) : '';

        $courses = Course::with(['entries' => fn ($query) => $query->where('user_id', $userId)])
            // キーワードがあるときだけ、授業名か担当教員名に含まれる授業に絞る
            // 入力値は SQL の文に直接つなげず、where() に「値」として渡す（プレースホルダー ? で送られる）
            // orWhere をかっこでくくるため、where(function ...) の中に書く
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->where('name', 'ilike', '%'.$keyword.'%')
                          ->orWhere('teacher', 'ilike', '%'.$keyword.'%');
                });
            })
            ->orderBy('day')
            ->orderBy('period')
            ->orderBy('id')
            ->get();

        return view('courses.index', ['courses' => $courses, 'keyword' => $keyword]);
    }

    public function show(Course $course)
    {
        // 授業のレビューを新しい順に取る。投稿者の名前も表示するので with('user') でまとめて取る（N+1 を防ぐ）
        $reviews = $course->reviews()->with('user')->latest()->get();

        return view('courses.show', ['course' => $course, 'reviews' => $reviews]);
    }
}
