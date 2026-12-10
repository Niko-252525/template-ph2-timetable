{{ $student->name }} さん

履修している授業「{{ $course->name }}」について、教務課からお知らせがあります。

■ {{ $announcement->title }}

{{ $announcement->body }}

------------------------------
授業：{{ $course->name }}（{{ $course->code }}）
出した日時：{{ $announcement->created_at->format('Y-m-d H:i') }}
授業のページ：{{ url('/courses/'.$course->id) }}

このメールは POSSE大学 時間割アプリから自動で送っています。
