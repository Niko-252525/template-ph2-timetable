@php
    $dayNames = [1 => '月', 2 => '火', 3 => '水', 4 => '木', 5 => '金'];
@endphp

<h1>{{ auth()->user()->name }}さんの時間割</h1>

<form method="POST" action="/logout">
    @csrf
    <button type="submit">ログアウト</button>
</form>

<p>登録件数：{{ $entries->count() }}</p>

@if ($entries->isEmpty())
    <p>まだ授業が登録されていません</p>
@else
    <table border="1">
        <tr>
            <th>曜日</th><th>時限</th><th>授業名</th><th>担当教員</th><th>教室</th><th>受講者数</th><th>操作</th>
        </tr>
        @foreach ($entries as $entry)
            <tr>
                <td>{{ $dayNames[$entry->course->day] }}</td>
                <td>{{ $entry->course->period }}</td>
                <td><a href="/courses/{{ $entry->course->id }}">{{ $entry->course->name }}</a></td>
                <td>{{ $entry->course->teacher ?? '担当未定' }}</td>
                <td>{{ $entry->course->room }}</td>
                {{-- この授業を履修登録している全学生の人数（自分を含む） --}}
                <td>{{ $entry->course->students_count }}人</td>
                <td>
                    <form method="POST" action="/entries/{{ $entry->id }}" style="display: inline;"
                          onsubmit="return confirm('本当にこの授業を削除しますか？');">
                        @csrf
                        @method('DELETE')
                        <button type="submit">削除</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </table>
@endif

<p><a href="/entries/create">授業を登録する</a> <a href="/courses">授業一覧</a></p>