<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\TimetableEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TimetableEntryController extends Controller
{
    public function index(Request $request)
    {
        // ログイン中のユーザーの行だけを取る（申請中・承認・却下のすべて）
        // 曜日・時限は courses にあるので、取り出したあとで並べ替える
        // with('course') で授業をまとめて取る（N+1 を防ぐ）
        // 授業ごとの受講者数は withCount('students') → students_count
        // students は承認済みだけに絞ってあるので、申請中・却下の学生は数えない
        $entries = $request->user()->entries()
            ->with(['course' => fn ($query) => $query->withCount('students')])
            ->get()
            ->sortBy(fn ($entry) => $entry->course->day * 10 + $entry->course->period);

        // 【W11】自分が履修している授業（承認済みの行だけ）の、最近7日間のお知らせを新しい順に取る
        // 申請中・却下の授業はまだ「履修している」とは言えないので出さない（メールの送り先と同じ決め方）
        $approvedCourseIds = $entries
            ->where('status', TimetableEntry::STATUS_APPROVED)
            ->pluck('course_id');

        $announcements = Announcement::whereIn('course_id', $approvedCourseIds)
            ->where('created_at', '>=', now()->subDays(Announcement::RECENT_DAYS))
            ->with('course:id,name')
            ->latest()
            ->orderByDesc('id')
            ->get();

        return view('entries.index', [
            'entries' => $entries,
            'announcements' => $announcements,
        ]);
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

        // ② この授業に、自分がすでに申請しているか（状態は問わない）
        //    却下された行も残っているので、UNIQUE(user_id, course_id) にぶつかる前にここで止める
        $existing = $request->user()->entries()->where('course_id', $course->id)->first();

        if ($existing) {
            $message = $existing->status === TimetableEntry::STATUS_REJECTED
                ? 'この授業は却下されたため、申請し直せません'
                : 'この授業はすでに申請しています（状態：'.$existing->statusLabel().'）';

            return redirect('/entries/create')
                ->withErrors(['course_id' => $message])
                ->withInput();
        }

        // ③ 同じ曜日・時限の授業が「自分の」時間割にすでにあるか
        //    却下された行は時間割を使っていないので、申請中・承認の行だけを見る
        $taken = $request->user()->entries()
            ->whereIn('status', [TimetableEntry::STATUS_PENDING, TimetableEntry::STATUS_APPROVED])
            ->whereHas('course', function ($query) use ($course) {
                $query->where('day', $course->day)
                      ->where('period', $course->period);
            })->exists();

        if ($taken) {
            return redirect('/entries/create')
                ->withErrors(['course_id' => 'その曜日・時限にはすでに授業を申請しています'])
                ->withInput();
        }

        // ④ 問題なければ「申請中」で保存。user_id はフォームから受け取らず、セッションのユーザーから決める
        //    status はモデルの $attributes で pending になる（フォームからは受け取らない）
        $request->user()->entries()->create(['course_id' => $course->id]);

        return redirect('/entries')->with('status', '「'.$course->name.'」を申請しました。教務課の承認を待ってください');
    }

    public function destroy(TimetableEntry $entry)
    {
        // 取り消しと承認が同時に起きると、「申請中だから消せる」と判断したあとで承認され、
        // 承認済みの行を消してしまうことがある。なので行をロックして最新の状態で判断する
        DB::transaction(function () use ($entry) {
            $locked = TimetableEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();

            // 認可：取り消してよいのは本人の「申請中」の行だけ（TimetableEntryPolicy::delete）
            // 他人の行や、承認・却下が決まった行なら 403 Forbidden にして止める（例外でトランザクションも取り消される）
            Gate::authorize('delete', $locked);

            $locked->delete();
        });

        return redirect('/entries')->with('status', '申請を取り消しました');
    }
}
