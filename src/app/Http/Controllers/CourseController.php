<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Tag;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        // 検索キーワード（/courses?q=...）。前後の空白は取り除く
        // ?q[]=... のように配列で送られてきたら、文字列ではないので検索しない
        $q = $request->query('q');
        $keyword = is_string($q) ? trim($q) : '';

        // 絞り込むタグ（/courses?tag=タグの id）。数字以外は無視する
        $t = $request->query('tag');
        $tagId = is_string($t) && ctype_digit($t) ? (int) $t : null;
        $selectedTag = $tagId ? Tag::find($tagId) : null;

        $courses = Course::query()
            // 関連データは授業の件数に関係なく、まとめて取る（Eager Loading で N+1 を防ぐ）
            // ・entries：ログイン中のユーザーの行だけ（自分の申請の状態の表示用）
            // ・tags：各授業のタグ
            ->with([
                'entries' => fn ($query) => $query->where('user_id', $userId),
                'tags' => fn ($query) => $query->orderBy('tags.id'),
            ])
            // 「気になる」の登録者数 → favorited_by_count
            ->withCount('favoritedBy')
            // 【W10】承認済みの受講者数 → students_count（students は status = 'approved' に絞ってある）
            ->withCount('students')
            // 自分が「気になる」に入れているか → is_favorited（true / false）
            // favorites と users を JOIN したクエリになるので、user_id はテーブル名付きで書く
            ->withExists(['favoritedBy as is_favorited' => fn ($query) => $query->where('favorites.user_id', $userId)])
            // キーワードがあるときだけ、授業名か担当教員名に含まれる授業に絞る
            // 入力値は SQL の文に直接つなげず、where() に「値」として渡す
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->where('name', 'ilike', '%'.$keyword.'%')
                          ->orWhere('teacher', 'ilike', '%'.$keyword.'%');
                });
            })
            // タグが選ばれているときだけ、そのタグが付いた授業に絞る（キーワードと併用できる）
            // tags と course_tag を JOIN するので、id は tags.id と書く（"id" is ambiguous を防ぐ）
            ->when($selectedTag, function ($query) use ($selectedTag) {
                $query->whereHas('tags', fn ($query) => $query->where('tags.id', $selectedTag->id));
            })
            ->orderBy('day')
            ->orderBy('period')
            ->orderBy('id')
            ->get();

        // 絞り込み用に、すべてのタグを並べる
        $tags = Tag::orderBy('id')->get();

        return view('courses.index', [
            'courses' => $courses,
            'keyword' => $keyword,
            'tags' => $tags,
            'selectedTag' => $selectedTag,
        ]);
    }

    public function show(Course $course)
    {
        // タグをまとめて取る
        $course->load(['tags' => fn ($query) => $query->orderBy('tags.id')]);

        // 受講者（timetable_entries でこの授業が「承認」になっている学生だけ）
        // 画面に出すのは氏名だけなので、users の id と name だけを取る（メールアドレスは取らない）
        $students = $course->students()->orderBy('users.id')->get(['users.id', 'users.name']);

        // 授業のレビューを新しい順に取る。投稿者の名前も表示するので with('user') でまとめて取る（N+1 を防ぐ）
        $reviews = $course->reviews()->with('user')->latest()->get();

        // 【W11】この授業のお知らせを新しい順に取る（ほかの授業のお知らせは course_id で混ざらない）
        // 同じ日時のときは id の大きいほう（あとから出したほう）を上にする
        $announcements = $course->announcements()->latest()->orderByDesc('id')->get();

        return view('courses.show', [
            'course' => $course,
            'students' => $students,
            'reviews' => $reviews,
            'announcements' => $announcements,
        ]);
    }
}
