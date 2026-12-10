@php
    $dayNames = [1 => '月', 2 => '火', 3 => '水', 4 => '木', 5 => '金'];
@endphp

<h1>授業一覧</h1>

@if ($errors->any())
    <p style="color: red;">{{ $errors->first() }}</p>
@endif

{{-- 検索は表示するだけでデータを変えないので GET で送る（GET なので @csrf はいらない） --}}
{{-- 【総合制作1】条件はすべて URL（クエリ文字列）に残るので、ブックマークや共有ができる --}}
{{-- page は送らないので、条件を変えて検索すると1ページ目に戻る --}}
<form method="GET" action="/courses">
    <input type="text" name="q" value="{{ $keyword }}" placeholder="授業名・担当教員名・コード">
    <select name="day">
        <option value="">曜日：指定なし</option>
        @foreach ($dayNames as $value => $label)
            <option value="{{ $value }}" @selected($day === $value)>{{ $label }}曜</option>
        @endforeach
    </select>
    <select name="period">
        <option value="">時限：指定なし</option>
        @foreach (range(1, 6) as $value)
            <option value="{{ $value }}" @selected($period === $value)>{{ $value }}限</option>
        @endforeach
    </select>
    <label>
        <input type="checkbox" name="vacant" value="1" @checked($vacantOnly)>
        空きのある授業だけ
    </label>
    <select name="tag">
        <option value="">タグ：指定なし</option>
        @foreach ($tags as $tag)
            <option value="{{ $tag->id }}" @selected($selectedTag && $selectedTag->id === $tag->id)>{{ $tag->name }}</option>
        @endforeach
    </select>
    <button type="submit">検索</button>
    @if ($filters !== [])
        <a href="/courses">条件をクリア</a>
    @endif
</form>

{{-- 件数は「絞り込んだ結果の全件数」（このページの件数ではない） --}}
@if ($courses->isEmpty())
    <p>全 {{ $courses->total() }} 件：このページに該当する授業はありません</p>
@else
<p>全 {{ $courses->total() }} 件中 {{ $courses->firstItem() }}〜{{ $courses->lastItem() }} 件を表示</p>

<table border="1">
    <tr>
        <th>気になる</th><th>曜日</th><th>時限</th><th>コード</th><th>授業名</th><th>タグ</th><th>担当教員</th><th>教室</th><th>受講者 / 定員</th><th>残り</th><th>申請中</th><th>履修</th>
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
                    {{-- 今の条件のまま、タグだけをこのタグに替える（page は付けないので1ページ目に戻る） --}}
                    <a href="/courses?{{ http_build_query(array_merge($filters, ['tag' => $tag->id])) }}">{{ $tag->name }}</a>
                @endforeach
            </td>
            <td>{{ $course->teacher ?? '担当未定' }}</td>
            <td>{{ $course->room }}</td>
            {{-- 受講者数は承認済みの学生だけ --}}
            <td>{{ $course->students_count }} / {{ $course->capacity }}人</td>
            {{-- 残り＝定員 − 承認済み（「空きのある」の判定と同じ数）。申請中の人数は判断材料として別に出す --}}
            <td>{{ max($course->capacity - $course->students_count, 0) }}人</td>
            <td>{{ $course->pending_count }}人</td>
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

{{-- ページ移動。リンクには withQueryString() で今の絞り込み条件が付いている --}}
@if ($courses->lastPage() > 1)
    <p>
        @if ($courses->previousPageUrl())
            <a href="{{ $courses->previousPageUrl() }}">前へ</a>
        @endif
        {{ $courses->currentPage() }} / {{ $courses->lastPage() }} ページ
        @if ($courses->nextPageUrl())
            <a href="{{ $courses->nextPageUrl() }}">次へ</a>
        @endif
    </p>
@endif

<p><a href="/entries">自分の時間割に戻る</a></p>
