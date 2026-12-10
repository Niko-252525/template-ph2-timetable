<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\TimetableEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TimetableEntryController extends Controller
{
    public function index(Request $request)
    {
        // ログイン中のユーザーの行だけを取る（$request->user()->entries() は WHERE user_id = 自分の id）
        // 曜日・時限は courses にあるので、取り出したあとで並べ替える
        // with('course') で授業をまとめて取る（N+1 を防ぐ）
        // さらに授業ごとの受講者数（自分を含む）を withCount('students') で数える → students_count
        // 授業が何件あっても、COUNT はサブクエリとして同じ1本の SQL に入る
        $entries = $request->user()->entries()
            ->with(['course' => fn ($query) => $query->withCount('students')])
            ->get()
            ->sortBy(fn ($entry) => $entry->course->day * 10 + $entry->course->period);

        return view('entries.index', ['entries' => $entries]);
    }

    public function create()
    {
        // セレクトボックスに並べる授業（曜日・時限の順）
        $courses = Course::orderBy('day')->orderBy('period')->orderBy('id')->get();

        return view('entries.create', ['courses' => $courses]);
    }

    public function store(Request $request)
    {
        // ⓪ 数字以外（例：abc）が送られてきたら、DB に問い合わせる前にフォームへ戻す
        if (! ctype_digit((string) $request->input('course_id'))) {
            return redirect('/entries/create')
                ->withErrors(['course_id' => '授業を一覧から選んでください'])
                ->withInput();
        }

        // ① 送られてきた授業が courses にあるか
        $course = Course::find($request->input('course_id'));

        if (! $course) {
            return redirect('/entries/create')
                ->withErrors(['course_id' => '授業を一覧から選んでください'])
                ->withInput();
        }

        // ② 同じ曜日・時限の授業が「自分の」時間割にすでにあるか（同じ授業をもう一度選んだときも含む）
        //    他のユーザーが同じ曜日・時限に登録していても関係ない
        $taken = $request->user()->entries()->whereHas('course', function ($query) use ($course) {
            $query->where('day', $course->day)
                  ->where('period', $course->period);
        })->exists();

        if ($taken) {
            return redirect('/entries/create')
                ->withErrors(['course_id' => 'その曜日・時限にはすでに授業が登録されています'])
                ->withInput();
        }

        // ③ 問題なければ保存。user_id はフォームから受け取らず、セッションのユーザーから決める
        $request->user()->entries()->create(['course_id' => $course->id]);

        return redirect('/entries');
    }

    public function destroy(TimetableEntry $entry)
    {
        // 認可：この行を消してよいのは登録した本人だけ（TimetableEntryPolicy::delete）
        // 他人の行の id を送られたら、ここで 403 Forbidden にして止める
        Gate::authorize('delete', $entry);

        $entry->delete();

        return redirect('/entries');
    }
}