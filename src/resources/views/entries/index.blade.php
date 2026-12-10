@php
    $dayNames = [1 => '月', 2 => '火', 3 => '水', 4 => '木', 5 => '金'];
@endphp

<h1>{{ auth()->user()->name }}さんの時間割</h1>

<form method="POST" action="/logout">
    @csrf
    <button type="submit">ログアウト</button>
</form>

{{-- 管理者にだけ承認の画面へのリンクを出す（見た目だけ。本当の守りはルートの can:admin） --}}
@can('admin')
    <p><a href="/admin/entries">履修申請の承認へ（教務課）</a></p>
@endcan

@if (session('status'))
    <p style="color: green;">{{ session('status') }}</p>
@endif

{{-- 【W11】履修している授業（承認済み）の最近のお知らせ --}}
<h2>最近のお知らせ（過去{{ \App\Models\Announcement::RECENT_DAYS }}日間）</h2>

@if ($announcements->isEmpty())
    <p>最近のお知らせはありません</p>
@else
    @foreach ($announcements as $announcement)
        <div style="border: 1px solid #c90; padding: 8px; margin-bottom: 8px;">
            <p>
                <a href="/courses/{{ $announcement->course->id }}">{{ $announcement->course->name }}</a>
                ：<strong>{{ $announcement->title }}</strong>
                （{{ $announcement->created_at->format('Y-m-d H:i') }}）
            </p>
            <p style="white-space: pre-wrap;">{{ $announcement->body }}</p>
        </div>
    @endforeach
@endif

<h2>時間割</h2>

<p>
    申請件数：{{ $entries->count() }}
    （承認 {{ $entries->where('status', 'approved')->count() }}
    ・申請中 {{ $entries->where('status', 'pending')->count() }}
    ・却下 {{ $entries->where('status', 'rejected')->count() }}）
</p>

@if ($entries->isEmpty())
    <p>まだ授業を申請していません</p>
@else
    <table border="1">
        <tr>
            <th>曜日</th><th>時限</th><th>授業名</th><th>担当教員</th><th>教室</th><th>受講者 / 定員</th><th>状態</th><th>決まった日時</th><th>操作</th>
        </tr>
        @foreach ($entries as $entry)
            <tr>
                <td>{{ $dayNames[$entry->course->day] }}</td>
                <td>{{ $entry->course->period }}</td>
                <td><a href="/courses/{{ $entry->course->id }}">{{ $entry->course->name }}</a></td>
                <td>{{ $entry->course->teacher ?? '担当未定' }}</td>
                <td>{{ $entry->course->room }}</td>
                {{-- 承認済みの学生だけの人数 --}}
                <td>{{ $entry->course->students_count }} / {{ $entry->course->capacity }}人</td>
                <td>{{ $entry->statusLabel() }}</td>
                <td>{{ $entry->decided_at?->format('Y-m-d H:i') ?? '-' }}</td>
                <td>
                    {{-- 取り消せるのは申請中の行だけ（ボタンは見た目。本当の守りは TimetableEntryPolicy） --}}
                    @if ($entry->isPending())
                        <form method="POST" action="/entries/{{ $entry->id }}" style="display: inline;"
                              onsubmit="return confirm('この申請を取り消しますか？');">
                            @csrf
                            @method('DELETE')
                            <button type="submit">取り消し</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
    </table>
@endif

<p><a href="/entries/create">授業を申請する</a> <a href="/courses">授業一覧</a></p>
