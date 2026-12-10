<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// 【W12】履修の申請と取り消しのルールを確かめる
// DatabaseTransactions：テストごとにトランザクションを始め、終わったら巻き戻す
// （RefreshDatabase はテーブルを作り直して courses の授業まで消すので使わない）
// 授業はテストごとに factory で作る（開発中の申請が残っている既存の授業に頼らない）
class EnrollmentTest extends TestCase
{
    use DatabaseTransactions;

    // ---- 申請 ----

    public function test_ログインしていないと申請できない(): void
    {
        $course = Course::factory()->create();

        $response = $this->post('/entries', ['course_id' => $course->id]);

        // ログイン画面へ回され、この授業の申請は1件も入らない
        $response->assertRedirect('/login');
        $this->assertSame(0, $course->entries()->count());
    }

    public function test_申請すると申請中の行が入る(): void
    {
        $student = User::factory()->create();
        $course = Course::factory()->create();

        $response = $this->actingAs($student)->post('/entries', ['course_id' => $course->id]);

        $response->assertRedirect('/entries');
        $response->assertSessionHasNoErrors();
        // その学生の行がちょうど1件、申請中で、まだ決まっていない（decided_at が空）
        $this->assertSame(1, $student->entries()->count());
        $this->assertDatabaseHas('timetable_entries', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => TimetableEntry::STATUS_PENDING,
            'decided_at' => null,
        ]);
    }

    public function test_却下された授業には申請し直せない(): void
    {
        $student = User::factory()->create();
        $course = Course::factory()->create();
        $rejected = TimetableEntry::factory()->rejected()->for($student)->for($course)->create([
            'decided_at' => '2026-12-01 10:00:00',
        ]);

        $response = $this->actingAs($student)->post('/entries', ['course_id' => $course->id]);

        // フォームに戻ってエラーが出る
        $response->assertRedirect('/entries/create');
        $response->assertSessionHasErrors('course_id');
        // 行は増えず、却下のまま（申請中に戻ったり、決まった日時が変わったりしない）
        $this->assertSame(1, $student->entries()->where('course_id', $course->id)->count());
        $this->assertDatabaseHas('timetable_entries', [
            'id' => $rejected->id,
            'status' => TimetableEntry::STATUS_REJECTED,
            'decided_at' => '2026-12-01 10:00:00',
        ]);
    }

    // ---- 取り消し ----

    public function test_ほかの学生の申請は取り消せない(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $entry = TimetableEntry::factory()->pending()->for($owner)->create();

        $response = $this->actingAs($other)->delete("/entries/{$entry->id}");

        $response->assertForbidden();
        $this->assertModelExists($entry);
        $this->assertDatabaseHas('timetable_entries', [
            'id' => $entry->id,
            'status' => TimetableEntry::STATUS_PENDING,
        ]);
    }

    public function test_自分の申請中の申請は取り消せる(): void
    {
        $student = User::factory()->create();
        $entry = TimetableEntry::factory()->pending()->for($student)->create();

        $response = $this->actingAs($student)->delete("/entries/{$entry->id}");

        $response->assertRedirect('/entries');
        $this->assertModelMissing($entry);
    }

    public function test_承認された申請は取り消せない(): void
    {
        $student = User::factory()->create();
        $entry = TimetableEntry::factory()->approved()->for($student)->create();

        $response = $this->actingAs($student)->delete("/entries/{$entry->id}");

        $response->assertForbidden();
        $this->assertModelExists($entry);
        $this->assertDatabaseHas('timetable_entries', [
            'id' => $entry->id,
            'status' => TimetableEntry::STATUS_APPROVED,
        ]);
    }
}
