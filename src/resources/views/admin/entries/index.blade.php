@php
    $dayNames = [1 => '月', 2 => '火', 3 => '水', 4 => '木', 5 => '金'];
@endphp

<h1>履修申請の承認（教務課）</h1>

<form method="POST" action="/logout">
    @csrf
    <button type="submit">ログアウト</button>
</form>

@if (session('status'))
    <p style="color: green;">{{ session('status') }}</p>
@endif
@if (session('error'))
    <p style="color: red;">{{ session('error') }}</p>
@endif

<p>申請中：{{ $entries->count() }}件</p>

@if ($entries->isEmpty())
    <p>申請中の申請はありません</p>
@else
    <table border="1">
        <tr>
            <th>申請日時</th><th>学生</th><th>曜日・時限</th><th>授業名</th><th>承認済み / 定員</th><th>操作</th>
        </tr>
        @foreach ($entries as $entry)
            <tr>
                <td>{{ $entry->created_at->format('Y-m-d H:i') }}</td>
                <td>{{ $entry->user->name }}</td>
                <td>{{ $dayNames[$entry->course->day] }}{{ $entry->course->period }}限</td>
                <td>{{ $entry->course->name }}</td>
                <td>{{ $entry->course->students_count }} / {{ $entry->course->capacity }}人</td>
                <td>
                    {{-- 定員に達していてもボタンは出す（本当の守りはサーバー側。画面が古くても承認時に必ず確かめる） --}}
                    <form method="POST" action="/admin/entries/{{ $entry->id }}/approve" style="display: inline;">
                        @csrf
                        @method('PATCH')
                        <button type="submit">承認</button>
                    </form>
                    <form method="POST" action="/admin/entries/{{ $entry->id }}/reject" style="display: inline;"
                          onsubmit="return confirm('この申請を却下しますか？');">
                        @csrf
                        @method('PATCH')
                        <button type="submit">却下</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </table>
@endif
