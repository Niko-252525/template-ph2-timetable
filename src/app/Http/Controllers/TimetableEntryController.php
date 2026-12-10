<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\TimetableEntry;
use Illuminate\Http\Request;

class TimetableEntryController extends Controller
{
    public function index()
    {
        // with('course') で授業をまとめて取る（N+1 を防ぐ）
        // 曜日・時限は courses にあるので、取り出したあとで並べ替える
        $entries = TimetableEntry::with('course')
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

        // ② 同じ曜日・時限の授業がすでに時間割にあるか（同じ授業をもう一度選んだときも含む）
        $taken = TimetableEntry::whereHas('course', function ($query) use ($course) {
            $query->where('day', $course->day)
                  ->where('period', $course->period);
        })->exists();

        if ($taken) {
            return redirect('/entries/create')
                ->withErrors(['course_id' => 'その曜日・時限にはすでに授業が登録されています'])
                ->withInput();
        }

        // ③ 問題なければ保存（保存するのは course_id だけ）
        TimetableEntry::create(['course_id' => $course->id]);

        return redirect('/entries');
    }

    public function destroy($id)
    {
        $entry = TimetableEntry::findOrFail($id);
        $entry->delete();

        return redirect('/entries');
    }
}