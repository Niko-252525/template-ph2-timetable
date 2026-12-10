@php
    $dayNames = [1 => '月', 2 => '火', 3 => '水', 4 => '木', 5 => '金'];
@endphp

<h1>{{ $course->name }}</h1>

@if (session('status'))
    <p style="color: green;">{{ session('status') }}</p>
@endif

<table border="1">
    <tr><th>コード</th><td>{{ $course->code }}</td></tr>
    <tr><th>担当教員</th><td>{{ $course->teacher ?? '担当未定' }}</td></tr>
    <tr><th>曜日・時限</th><td>{{ $dayNames[$course->day] }}{{ $course->period }}限</td></tr>
    <tr><th>教室</th><td>{{ $course->room }}</td></tr>
    <tr><th>単位</th><td>{{ $course->credits }}</td></tr>
    <tr><th>区分</th><td>{{ $course->required ? '必修' : '選択' }}</td></tr>
    <tr><th>定員</th><td>{{ $course->capacity }}人</td></tr>
    <tr>
        <th>タグ</th>
        <td>
            @forelse ($course->tags as $tag)
                <a href="/courses?tag={{ $tag->id }}">{{ $tag->name }}</a>
            @empty
                なし
            @endforelse
        </td>
    </tr>
</table>

{{-- 【W11】授業のお知らせ（新しい順） --}}
<h2>お知らせ（{{ $announcements->count() }}件）</h2>

@if ($announcements->isEmpty())
    <p>お知らせはありません</p>
@else
    @foreach ($announcements as $announcement)
        <div style="border: 1px solid #c90; padding: 8px; margin-bottom: 8px;">
            <p><strong>{{ $announcement->title }}</strong>（{{ $announcement->created_at->format('Y-m-d H:i') }}）</p>
            {{-- 本文は {{ }} でエスケープして出し、改行は CSS で残す --}}
            <p style="white-space: pre-wrap;">{{ $announcement->body }}</p>
        </div>
    @endforeach
@endif

{{-- お知らせを出すフォームは教務課にだけ出す（見た目だけ。本当の守りはルートの can:admin） --}}
@can('admin')
    <h3>お知らせを出す（教務課）</h3>
    <p>出すと、この授業を履修している学生（承認済み {{ $students->count() }}人）にメールが届きます。</p>

    <form method="POST" action="/admin/courses/{{ $course->id }}/announcements"
          onsubmit="return confirm('お知らせを出して、履修している学生にメールを送りますか？');">
        @csrf
        <p>
            タイトル（100文字以内）<br>
            <input type="text" name="announcement[title]" value="{{ old('announcement.title') }}" size="60" maxlength="100">
            @error('announcement.title')
                <br><span style="color: red;">{{ $message }}</span>
            @enderror
        </p>
        <p>
            本文（2000文字以内）<br>
            <textarea name="announcement[body]" rows="5" cols="60">{{ old('announcement.body') }}</textarea>
            @error('announcement.body')
                <br><span style="color: red;">{{ $message }}</span>
            @enderror
        </p>
        <button type="submit">お知らせを出す</button>
    </form>
@endcan

{{-- 受講者は承認済みの学生だけ（申請中・却下の学生は出さない） --}}
<h2>受講者（{{ $students->count() }} / {{ $course->capacity }}人）</h2>

{{-- 他の学生の個人情報なので、表示するのは氏名だけ（メールアドレスなどは出さない） --}}
@if ($students->isEmpty())
    <p>まだ受講が決まった学生はいません</p>
@else
    <ul>
        @foreach ($students as $student)
            <li>{{ $student->name }}</li>
        @endforeach
    </ul>
@endif

<h2>レビューを書く</h2>

<form method="POST" action="/courses/{{ $course->id }}/reviews">
    @csrf
    <p>
        <textarea name="body" rows="4" cols="60">{{ old('body') }}</textarea>
        @error('body')
            <br><span style="color: red;">{{ $message }}</span>
        @enderror
    </p>
    <button type="submit">投稿</button>
</form>

<h2>レビュー（{{ $reviews->count() }}件）</h2>

@if ($reviews->isEmpty())
    <p>まだレビューはありません</p>
@else
    @foreach ($reviews as $review)
        <div style="border: 1px solid #ccc; padding: 8px; margin-bottom: 8px;">
            <p>{{ $review->user->name }}（{{ $review->created_at->format('Y-m-d H:i') }}）</p>
            {{-- 本文は {{ }} で出す。< > などはエスケープされ、HTML タグとしてではなく文字のまま表示される --}}
            {{-- 改行だけは見た目に残したいので、CSS の white-space で表示する（{!! !!} や nl2br は使わない） --}}
            <p style="white-space: pre-wrap;">{{ $review->body }}</p>

            {{-- ボタンを出すのは本人のときだけ。ただしこれは見た目だけで、本当の守りはサーバー側の Gate::authorize --}}
            @can('delete', $review)
                <form method="POST" action="/reviews/{{ $review->id }}" style="display: inline;"
                      onsubmit="return confirm('本当にこのレビューを削除しますか？');">
                    @csrf
                    @method('DELETE')
                    <button type="submit">削除</button>
                </form>
            @endcan
        </div>
    @endforeach
@endif

<p><a href="/courses">授業一覧に戻る</a> <a href="/entries">自分の時間割に戻る</a></p>
