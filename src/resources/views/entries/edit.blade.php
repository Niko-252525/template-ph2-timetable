@php
    $dayNames = [1 => '月', 2 => '火', 3 => '水', 4 => '木', 5 => '金'];
@endphp

<h1>授業を編集する</h1>

<form method="POST" action="/entries/{{ $entry->id }}">
    @csrf
    @method('PUT')

    <p>{{ $dayNames[$entry->day] }}曜 {{ $entry->period }}限（曜日・時限は変更できません）</p>

    <p>
        <label>授業名
            <input type="text" name="title" value="{{ old('title', $entry->title) }}" required>
        </label>
        @error('title')
            <span style="color: red;">{{ $message }}</span>
        @enderror
    </p>

    <p>
        <label>教室
            <input type="text" name="room" value="{{ old('room', $entry->room) }}">
        </label>
    </p>

    <button type="submit">保存</button>
</form>

<p><a href="/entries">一覧に戻る</a></p>
