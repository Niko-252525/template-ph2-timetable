<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Tag;
use App\Models\TimetableEntry;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    // 【総合制作1】授業一覧の1ページの件数
    private const PER_PAGE = 10;

    public function index(Request $request)
    {
        $userId = $request->user()->id;

        // 検索キーワード（/courses?q=...）。前後の空白は取り除く
        // ?q[]=... のように配列で送られてきたら、文字列ではないので検索しない
        $q = $request->query('q');
        $keyword = is_string($q) ? trim($q) : '';

        // 絞り込むタグ（/courses?tag=タグの id）。数字以外は無視する（曜日・時限と同じ queryInt で取り出す）
        $tagId = $this->queryInt($request, 'tag', 1, PHP_INT_MAX);
        $selectedTag = $tagId ? Tag::find($tagId) : null;

        // 【総合制作1】曜日（1=月〜5=金）と時限（1〜6）。範囲外や数字以外は「指定なし」として無視する
        $day = $this->queryInt($request, 'day', 1, 5);
        $period = $this->queryInt($request, 'period', 1, 6);

        // 空きのある授業だけにするか（?vacant=1 のときだけ。ほかの値は「指定なし」）
        $vacantOnly = $request->query('vacant') === '1';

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
            // 【総合制作1】申請中の人数 → pending_count（空きの判定には使わず、画面に出して判断材料にする）
            ->withCount(['entries as pending_count' => fn ($query) => $query->where('status', TimetableEntry::STATUS_PENDING)])
            // 自分が「気になる」に入れているか → is_favorited（true / false）
            // favorites と users を JOIN したクエリになるので、user_id はテーブル名付きで書く
            ->withExists(['favoritedBy as is_favorited' => fn ($query) => $query->where('favorites.user_id', $userId)])
            // キーワードがあるときだけ、授業名・担当教員名・授業コード（総合制作1で追加）のどれかに含まれる授業に絞る
            // 入力値は SQL の文に直接つなげず、where() に「値」として渡す
            ->when($keyword !== '', function ($query) use ($keyword) {
                // % と _ は LIKE では「何にでも一致」の記号なので、\ を付けて「文字そのもの」として探す
                $pattern = '%'.addcslashes($keyword, '\\%_').'%';

                $query->where(function ($query) use ($pattern) {
                    $query->where('name', 'ilike', $pattern)
                          ->orWhere('teacher', 'ilike', $pattern)
                          ->orWhere('code', 'ilike', $pattern);
                });
            })
            // タグが選ばれているときだけ、そのタグが付いた授業に絞る（キーワードと併用できる）
            // tags と course_tag を JOIN するので、id は tags.id と書く（"id" is ambiguous を防ぐ）
            ->when($selectedTag, function ($query) use ($selectedTag) {
                $query->whereHas('tags', fn ($query) => $query->where('tags.id', $selectedTag->id));
            })
            // 曜日・時限が選ばれているときだけ絞る
            ->when($day, fn ($query) => $query->where('day', $day))
            ->when($period, fn ($query) => $query->where('period', $period))
            // 空きのある授業：定員 > 承認済みの人数（W10 の承認で定員と比べる数と同じ。申請中・却下は数えない）
            // 右辺はサブクエリ。where() の3つ目にクロージャを渡すと「(SELECT count(*) ...)」と比べる SQL になる
            // 絞り込みを DB で行うので、ページ分けの件数とずれない
            ->when($vacantOnly, function ($query) {
                $query->where('capacity', '>', function ($sub) {
                    $sub->selectRaw('count(*)')
                        ->from('timetable_entries')
                        ->whereColumn('timetable_entries.course_id', 'courses.id')
                        ->where('timetable_entries.status', TimetableEntry::STATUS_APPROVED);
                });
            })
            // 並び順の最後に id を入れて、同じ曜日・時限の授業がページの境目で入れ替わらないようにする
            ->orderBy('day')
            ->orderBy('period')
            ->orderBy('id')
            // 1ページ10件。?page= が数字でなければ1ページ目になる
            // withQueryString()：ページのリンクに今のクエリ文字列（絞り込みの条件）を付ける
            //  → 次のページに移っても条件が外れない
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        // 絞り込み用に、すべてのタグを並べる
        $tags = Tag::orderBy('id')->get();

        return view('courses.index', [
            'courses' => $courses,
            'keyword' => $keyword,
            'tags' => $tags,
            'selectedTag' => $selectedTag,
            'day' => $day,
            'period' => $period,
            'vacantOnly' => $vacantOnly,
            // 今の絞り込み条件（指定のあるものだけ）。表のタグのリンクで、条件を残したままタグを替えるのに使う
            'filters' => array_filter([
                'q' => $keyword,
                'day' => $day,
                'period' => $period,
                'tag' => $selectedTag?->id,
                'vacant' => $vacantOnly ? 1 : null,
            ]),
        ]);
    }

    // クエリ文字列の値を、min〜max の整数として取り出す
    // 配列（?day[]=1）・数字以外・範囲外なら null（＝その条件は指定なし）
    private function queryInt(Request $request, string $key, int $min, int $max): ?int
    {
        $value = $request->query($key);

        if (! is_string($value) || ! ctype_digit($value)) {
            return null;
        }

        $number = (int) $value;

        return $number >= $min && $number <= $max ? $number : null;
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
