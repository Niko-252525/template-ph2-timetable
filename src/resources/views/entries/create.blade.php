@php
    $dayNames = [1 => '月', 2 => '火', 3 => '水', 4 => '木', 5 => '金'];
@endphp

<h1>授業を登録する</h1>

<form method="POST" action="/entries">
    @csrf

    <p>
        <label>授業
            <select name="course_id">
                @foreach ($courses as $course)
                    <option value="{{ $course->id }}" @selected(old('course_id') == $course->id)>
                        {{ $dayNames[$course->day] }}{{ $course->period }} {{ $course->name }}（{{ $course->teacher ?? '担当未定' }}）
                    </option>
                @endforeach
            </select>
        </label>
        @error('course_id')
            <span style="color: red;">{{ $message }}</span>
        @enderror
    </p>

    <button type="submit">登録</button>
</form>

<p><a href="/entries">一覧に戻る</a></p>