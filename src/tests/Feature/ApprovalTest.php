<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// 【W12】教務課（管理者）の承認のルールを確かめる
// 認可は「学生は止まる」と「管理者は通る」の両側から、定員は境界の両側（あと1人／ちょうど）から確かめる
class ApprovalTest extends TestCase
{
    use DatabaseTransactions;

    // ---- だれが使えるか ----

    public function test_学生は承認の画面を開けない(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/admin/entries')->assertForbidden();
    }

    public function test_管理者は承認の画面を開ける(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/entries')->assertOk();
    }

    public function test_学生は承認できない(): void
    {
        $student = User::factory()->create();
        $entry = TimetableEntry::factory()->pending()->for($student)->create();

        // 画面を通さず、承認のリクエストを直接送る
        $response = $this->actingAs($student)->patch("/admin/entries/{$entry->id}/approve");

        $response->assertForbidden();
        $this->assertDatabaseHas('timetable_entries', [
            'id' => $entry->id,
            'status' => TimetableEntry::STATUS_PENDING,
            'decided_at' => null,
        ]);
    }

    // ---- 承認 ----

    public function test_管理者が承認すると承認済みになる(): void
    {
        $admin = User::factory()->admin()->create();
        $entry = TimetableEntry::factory()->pending()->create();

        $response = $this->actingAs($admin)->patch("/admin/entries/{$entry->id}/approve");

        $response->assertRedirect('/admin/entries');
        $response->assertSessionHas('status', '承認しました');
        $entry->refresh();
        $this->assertSame(TimetableEntry::STATUS_APPROVED, $entry->status);
        $this->assertNotNull($entry->decided_at);
    }

    public function test_定員まであと1人なら承認できる(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->capacity(2)->create();
        TimetableEntry::factory()->approved()->for($course)->create();   // 承認済み 1人（定員 2）
        // ほかの学生の申請中・却下の行は受講者ではないので、定員に数えてはいけない
        TimetableEntry::factory()->pending()->for($course)->create();
        TimetableEntry::factory()->rejected()->for($course)->create();
        $entry = TimetableEntry::factory()->pending()->for($course)->create();

        $response = $this->actingAs($admin)->patch("/admin/entries/{$entry->id}/approve");

        $response->assertRedirect('/admin/entries');
        $response->assertSessionMissing('error');
        $this->assertSame(TimetableEntry::STATUS_APPROVED, $entry->fresh()->status);
        $this->assertSame(2, $course->students()->count());
    }

    public function test_定員に達した授業は承認できない(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->capacity(2)->create();
        TimetableEntry::factory()->count(2)->approved()->for($course)->create();   // 承認済み 2人（定員 2）
        $entry = TimetableEntry::factory()->pending()->for($course)->create();

        $response = $this->actingAs($admin)->patch("/admin/entries/{$entry->id}/approve");

        $response->assertRedirect('/admin/entries');
        $response->assertSessionHas('error');
        // 申請中のまま、決まった日時も入らない。受講者も 2人のまま
        $this->assertDatabaseHas('timetable_entries', [
            'id' => $entry->id,
            'status' => TimetableEntry::STATUS_PENDING,
            'decided_at' => null,
        ]);
        $this->assertSame(2, $course->students()->count());
    }

    public function test_却下した申請はあとから承認できない(): void
    {
        $admin = User::factory()->admin()->create();
        $entry = TimetableEntry::factory()->rejected()->create([
            'decided_at' => '2026-12-01 10:00:00',
        ]);

        $response = $this->actingAs($admin)->patch("/admin/entries/{$entry->id}/approve");

        $response->assertRedirect('/admin/entries');
        $response->assertSessionHas('error');
        // 却下のまま、却下した日時も書き換わらない
        $this->assertDatabaseHas('timetable_entries', [
            'id' => $entry->id,
            'status' => TimetableEntry::STATUS_REJECTED,
            'decided_at' => '2026-12-01 10:00:00',
        ]);
    }
}
