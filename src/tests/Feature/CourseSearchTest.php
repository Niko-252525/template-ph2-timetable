<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Tag;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// 【総合制作1】授業を探しやすくしたい（絞り込み・検索・ページ分け）
// テスト用 DB には開発用の授業（30件）も入っているので、結果の件数を数えるテストでは
// テストで作った授業だけに付く名前（$token）でキーワード検索して、ほかの授業が混ざらないようにする
class CourseSearchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_曜日と時限で絞り込むとその曜日と時限の授業だけが出る(): void
    {
        $student = User::factory()->create();
        $token = 'さがす'.uniqid();
        $hit = Course::factory()->create(['name' => $token.'A', 'day' => 1, 'period' => 2]);
        $otherDay = Course::factory()->create(['name' => $token.'B', 'day' => 2, 'period' => 2]);
        $otherPeriod = Course::factory()->create(['name' => $token.'C', 'day' => 1, 'period' => 3]);

        $response = $this->actingAs($student)->get('/courses?'.http_build_query(['q' => $token, 'day' => 1, 'period' => 2]));

        $response->assertOk();
        $ids = $response->viewData('courses')->pluck('id')->all();
        $this->assertSame([$hit->id], $ids);
        $response->assertDontSee($otherDay->name);
        $response->assertDontSee($otherPeriod->name);
    }

    // ---- ページ分け ----

    public function test_結果は1ページ10件に分かれる(): void
    {
        $student = User::factory()->create();
        $token = 'さがす'.uniqid();
        Course::factory()->count(12)->sequence(fn ($s) => ['name' => $token.sprintf('%02d', $s->index)])->create();

        $first = $this->actingAs($student)->get('/courses?'.http_build_query(['q' => $token]));
        $second = $this->actingAs($student)->get('/courses?'.http_build_query(['q' => $token, 'page' => 2]));

        $this->assertSame(12, $first->viewData('courses')->total());
        $this->assertCount(10, $first->viewData('courses'));
        $this->assertCount(2, $second->viewData('courses'));
        // 1ページ目と2ページ目で同じ授業が重ならない
        $this->assertEmpty(array_intersect(
            $first->viewData('courses')->pluck('id')->all(),
            $second->viewData('courses')->pluck('id')->all(),
        ));
    }

    public function test_次のページに移っても絞り込み条件が外れない(): void
    {
        $student = User::factory()->create();
        $token = 'さがす'.uniqid();
        // 月曜2限が12件、火曜2限が5件。2ページ目にも月曜2限だけが出るはず
        Course::factory()->count(12)->create(['name' => $token.'月', 'day' => 1, 'period' => 2]);
        Course::factory()->count(5)->create(['name' => $token.'火', 'day' => 2, 'period' => 2]);

        $response = $this->actingAs($student)->get('/courses?'.http_build_query(['q' => $token, 'day' => 1, 'period' => 2, 'page' => 2]));

        $courses = $response->viewData('courses');
        $this->assertSame(12, $courses->total());
        $this->assertCount(2, $courses);
        $this->assertTrue($courses->every(fn ($course) => $course->day === 1 && $course->period === 2));
    }

    public function test_ページのリンクに絞り込み条件が残る(): void
    {
        $student = User::factory()->create();
        $token = 'さがす'.uniqid();
        Course::factory()->count(12)->create(['name' => $token, 'day' => 1, 'period' => 2]);

        $response = $this->actingAs($student)->get('/courses?'.http_build_query(['q' => $token, 'day' => 1, 'period' => 2, 'vacant' => 1]));

        $next = $response->viewData('courses')->nextPageUrl();
        parse_str(parse_url($next, PHP_URL_QUERY), $query);
        $this->assertSame(['q' => $token, 'day' => '1', 'period' => '2', 'vacant' => '1', 'page' => '2'], $query);
        // 画面の「次へ」のリンクにも、条件付きの URL が出ている（HTML では & が &amp; になるので、エスケープして比べる）
        $response->assertSee($next);
    }

    // ---- 空きのある授業 ----

    public function test_空きのある授業だけに絞ると定員に達した授業は出ない(): void
    {
        $student = User::factory()->create();
        $token = 'さがす'.uniqid();
        $full = Course::factory()->capacity(2)->create(['name' => $token.'満員']);
        TimetableEntry::factory()->count(2)->approved()->for($full)->create();
        $oneLeft = Course::factory()->capacity(2)->create(['name' => $token.'残り1']);
        TimetableEntry::factory()->approved()->for($oneLeft)->create();

        $vacant = $this->actingAs($student)->get('/courses?'.http_build_query(['q' => $token, 'vacant' => 1]));
        $all = $this->actingAs($student)->get('/courses?'.http_build_query(['q' => $token]));

        // 境界の両側：定員ちょうどは出ない／あと1人は出る。チェックを外せば両方出る
        $this->assertSame([$oneLeft->id], $vacant->viewData('courses')->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$full->id, $oneLeft->id], $all->viewData('courses')->pluck('id')->all());
    }

    public function test_申請中の学生は空きの計算に数えない(): void
    {
        $student = User::factory()->create();
        $token = 'さがす'.uniqid();
        // 定員1で、承認済み0人。申請中と却下が1人ずついても、まだ空きがある
        $course = Course::factory()->capacity(1)->create(['name' => $token]);
        TimetableEntry::factory()->pending()->for($course)->create();
        TimetableEntry::factory()->rejected()->for($course)->create();

        $response = $this->actingAs($student)->get('/courses?'.http_build_query(['q' => $token, 'vacant' => 1]));

        $this->assertSame([$course->id], $response->viewData('courses')->pluck('id')->all());
    }

    // ---- キーワード・タグ ----

    public function test_キーワードで授業名と担当教員名と授業コードを検索できる(): void
    {
        $student = User::factory()->create();
        $token = 'kw'.uniqid();
        $byName = Course::factory()->create(['name' => '授業'.$token]);
        $byTeacher = Course::factory()->create(['teacher' => '先生'.$token]);
        $byCode = Course::factory()->create(['code' => strtoupper($token)]);   // 大文字・小文字は区別しない

        $response = $this->actingAs($student)->get('/courses?'.http_build_query(['q' => $token]));

        $this->assertEqualsCanonicalizing(
            [$byName->id, $byTeacher->id, $byCode->id],
            $response->viewData('courses')->pluck('id')->all(),
        );
    }

    public function test_キーワードの記号は文字そのものとして検索される(): void
    {
        $student = User::factory()->create();
        $token = 'kw'.uniqid();
        $withPercent = Course::factory()->create(['name' => $token.'100%']);
        Course::factory()->create(['name' => $token.'1000']);

        // % が「何にでも一致」として扱われると、2つとも出てしまう
        $response = $this->actingAs($student)->get('/courses?'.http_build_query(['q' => $token.'100%']));

        $this->assertSame([$withPercent->id], $response->viewData('courses')->pluck('id')->all());
    }

    public function test_タグとほかの条件を組み合わせて絞り込める(): void
    {
        $student = User::factory()->create();
        $token = 'さがす'.uniqid();
        $tag = Tag::create(['name' => 'テスト用タグ'.uniqid()]);
        $hit = Course::factory()->create(['name' => $token, 'day' => 3, 'period' => 4]);
        $noTag = Course::factory()->create(['name' => $token, 'day' => 3, 'period' => 4]);
        $otherDay = Course::factory()->create(['name' => $token, 'day' => 4, 'period' => 4]);
        $hit->tags()->attach($tag);
        $otherDay->tags()->attach($tag);

        $response = $this->actingAs($student)->get('/courses?'.http_build_query(['q' => $token, 'tag' => $tag->id, 'day' => 3]));

        $this->assertSame([$hit->id], $response->viewData('courses')->pluck('id')->all());
        // 表のタグのリンクは、今の条件（キーワード・曜日）を残したままタグを替える
        $response->assertSee('/courses?'.http_build_query(['q' => $token, 'day' => 3, 'tag' => $tag->id]));
    }

    // ---- おかしな値・ログイン ----

    public function test_範囲外の曜日や時限は無視される(): void
    {
        $student = User::factory()->create();
        $token = 'さがす'.uniqid();
        Course::factory()->create(['name' => $token, 'day' => 1, 'period' => 1]);
        Course::factory()->create(['name' => $token, 'day' => 5, 'period' => 6]);

        // day=9・period=0・tag=数字以外・vacant=1以外 は「指定なし」になり、2件とも出る
        $response = $this->actingAs($student)->get('/courses?'.http_build_query([
            'q' => $token, 'day' => 9, 'period' => 0, 'tag' => 'abc', 'vacant' => 'yes',
        ]));

        $response->assertOk();
        $this->assertSame(2, $response->viewData('courses')->total());
    }

    public function test_配列で送られた条件でもエラーにならない(): void
    {
        $student = User::factory()->create();

        // ?q[]=a&day[]=1 のように、開発者ツールや URL の書き換えで配列を送られても 500 にしない
        $response = $this->actingAs($student)->get('/courses?q[]=a&day[]=1&period[]=2&tag[]=1&vacant[]=1&page[]=2');

        $response->assertOk();
    }

    public function test_最後のページより後ろを開くと該当なしと出る(): void
    {
        $student = User::factory()->create();
        $token = 'さがす'.uniqid();
        Course::factory()->create(['name' => $token]);

        $response = $this->actingAs($student)->get('/courses?'.http_build_query(['q' => $token, 'page' => 99]));

        $response->assertOk();
        $this->assertCount(0, $response->viewData('courses'));
        $response->assertSee('該当する授業はありません');
    }

    public function test_ログインしていないと授業一覧を開けない(): void
    {
        $this->get('/courses?day=1&period=2&vacant=1')->assertRedirect('/login');
    }

    public function test_ログインすると授業一覧を開ける(): void
    {
        $student = User::factory()->create();

        $response = $this->actingAs($student)->get('/courses');

        $response->assertOk();
        $response->assertSee('空きのある授業だけ');
    }
}
