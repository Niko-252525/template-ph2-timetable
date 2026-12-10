@php
    $dayNames = [1 => '月', 2 => '火', 3 => '水', 4 => '木', 5 => '金'];
@endphp

<h1>授業一覧</h1>

{{-- 検索は表示するだけでデータを変えないので GET で送る（GET なので @csrf はいらない） --}}
<form method="GET" action="/courses">
    <input type="text" name="q" value="{{ $keyword }}" placeholder="授業名・担当教員名">
    <button type="submit">検索</button>
    @if ($keyword !== '')
        <a href="/courses">クリア</a>
    @endif
</form>

@if ($keyword !== '')
    <p>「{{ $keyword }}」の検索結果：{{ $courses->count() }}件</p>
@endif

@if ($courses->isEmpty())
    <p>該当する授業はありません</p>
@else

<table border="1">
    <tr>
        <th>曜日</th><th>時限</th><th>コード</th><th>授業名</th><th>担当教員</th><th>教室</th><th>登録</th>
    </tr>
    @foreach ($courses as $course)
        <tr>
            <td>{{ $dayNames[$course->day] }}</td>
            <td>{{ $course->period }}</td>
            <td>{{ $course->code }}</td>
            <td><a href="/courses/{{ $course->id }}">{{ $course->name }}</a></td>
            <td>{{ $course->teacher ?? '担当未定' }}</td>
            <td>{{ $course->room }}</td>
            <td>
                @if ($course->entries->isNotEmpty())
                    <span style="color: green; font-weight: bold;">登録済み</span>
                @else
                    <form method="POST" action="/entries" style="display: inline;">
                        @csrf
                        <input type="hidden" name="course_id" value="{{ $course->id }}">
                        <button type="submit">登録</button>
                    </form>
                @endif
            </td>
        </tr>
    @endforeach
</table>
@endif

<p><a href="/entries">自分の時間割に戻る</a></p>
