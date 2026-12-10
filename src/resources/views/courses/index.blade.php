@php
    $dayNames = [1 => '月', 2 => '火', 3 => '水', 4 => '木', 5 => '金'];
@endphp

<h1>授業一覧</h1>

@if ($errors->any())
    <p style="color: red;">{{ $errors->first() }}</p>
@endif

{{-- 検索は表示するだけでデータを変えないので GET で送る（GET なので @csrf はいらない） --}}
<form method="GET" action="/courses">
    <input type="text" name="q" value="{{ $keyword }}" placeholder="授業名・担当教員名">
    {{-- タグで絞り込み中なら、キーワード検索してもタグの条件を残す --}}
    @if ($selectedTag)
        <input type="hidden" name="tag" value="{{ $selectedTag->id }}">
    @endif
    <button type="submit">検索</button>
    @if ($keyword !== '' || $selectedTag)
        <a href="/courses">クリア</a>
    @endif
</form>

{{-- タグで絞り込む。キーワードがあれば、それも URL に残す --}}
<p>
    タグ：
    @foreach ($tags as $tag)
        @if ($selectedTag && $selectedTag->id === $tag->id)
            <strong>[{{ $tag->name }}]</strong>
        @else
            <a href="/courses?{{ http_build_query(array_filter(['q' => $keyword, 'tag' => $tag->id])) }}">[{{ $tag->name }}]</a>
        @endif
    @endforeach
    @if ($selectedTag)
        <a href="/courses?{{ http_build_query(array_filter(['q' => $keyword])) }}">タグを外す</a>
    @endif
</p>

@if ($keyword !== '' || $selectedTag)
    <p>
        @if ($keyword !== '')「{{ $keyword }}」@endif
        @if ($selectedTag)タグ「{{ $selectedTag->name }}」@endif
        の検索結果：{{ $courses->count() }}件
    </p>
@endif

@if ($courses->isEmpty())
    <p>該当する授業はありません</p>
@else

<table border="1">
    <tr>
        <th>気になる</th><th>曜日</th><th>時限</th><th>コード</th><th>授業名</th><th>タグ</th><th>担当教員</th><th>教室</th><th>受講者 / 定員</th><th>履修</th>
    </tr>
    @foreach ($courses as $course)
        @php
            // 自分の申請（0件か1件）。with() で自分の行だけに絞って取ってある
            $myEntry = $course->entries->first();
        @endphp
        <tr>
            <td>
                {{-- ★（追加済み）なら DELETE で解除、☆（未追加）なら POST で追加 --}}
                <form method="POST" action="/courses/{{ $course->id }}/favorite" style="display: inline;">
                    @csrf
                    @if ($course->is_favorited)
                        @method('DELETE')
                        <button type="submit" title="気になるから外す">★</button>
                    @else
                        <button type="submit" title="気になるに追加">☆</button>
                    @endif
                </form>
                {{ $course->favorited_by_count }}
            </td>
            <td>{{ $dayNames[$course->day] }}</td>
            <td>{{ $course->period }}</td>
            <td>{{ $course->code }}</td>
            <td><a href="/courses/{{ $course->id }}">{{ $course->name }}</a></td>
            <td>
                @foreach ($course->tags as $tag)
                    <a href="/courses?{{ http_build_query(array_filter(['q' => $keyword, 'tag' => $tag->id])) }}">{{ $tag->name }}</a>
                @endforeach
            </td>
            <td>{{ $course->teacher ?? '担当未定' }}</td>
            <td>{{ $course->room }}</td>
            {{-- 受講者数は承認済みの学生だけ --}}
            <td>{{ $course->students_count }} / {{ $course->capacity }}人</td>
            <td>
                @if ($myEntry)
                    {{-- すでに申請している授業は、状態だけを出す（却下された授業には申請し直せない） --}}
                    <span>{{ $myEntry->statusLabel() }}</span>
                @else
                    <form method="POST" action="/entries" style="display: inline;">
                        @csrf
                        <input type="hidden" name="course_id" value="{{ $course->id }}">
                        <button type="submit">申請</button>
                    </form>
                @endif
            </td>
        </tr>
    @endforeach
</table>
@endif

<p><a href="/entries">自分の時間割に戻る</a></p>
