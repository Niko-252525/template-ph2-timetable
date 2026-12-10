<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\TimetableEntry;
use Illuminate\Support\Facades\DB;

// 教務課（管理者）が申請を承認・却下する画面
// 管理者かどうかはルート（middleware('can:admin')）で確かめているので、ここに来るのは管理者だけ
class EntryApprovalController extends Controller
{
    public function index()
    {
        // 申請中の行を古い順に。学生と授業をまとめて取り（N+1 を防ぐ）、授業ごとの承認済みの人数も数える
        $entries = TimetableEntry::where('status', TimetableEntry::STATUS_PENDING)
            ->with(['user:id,name', 'course' => fn ($query) => $query->withCount('students')])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return view('admin.entries.index', ['entries' => $entries]);
    }

    public function approve(TimetableEntry $entry)
    {
        // 「確かめる → 数える → 比べる → 保存する」を1つのトランザクションにまとめる
        // 返り値はエラーメッセージ（問題なければ null）
        $error = DB::transaction(function () use ($entry) {
            // ① 授業の行を FOR UPDATE でロックする
            //    同じ授業を承認しようとする別のリクエストは、このトランザクションが終わるまでここで待たされる
            //    → 「数える〜保存する」が同じ授業について1本ずつ順番に実行される
            //    （PostgreSQL では COUNT に FOR UPDATE を付けられないので、数える行ではなく「授業の行」を鍵にする）
            $course = Course::whereKey($entry->course_id)->lockForUpdate()->firstOrFail();

            // ② 申請の行もロックして、DB から最新の状態を読み直す
            //    ルートモデルバインディングで取った $entry は、ロックを取る前に読んだ古い値かもしれない
            $locked = TimetableEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();

            // ③ 許される状態の移り方は「申請中 → 承認」だけ（却下や承認済みからは承認できない）
            if (! $locked->isPending()) {
                return 'この申請はすでに「'.$locked->statusLabel().'」になっているため承認できません';
            }

            // ④ ロックを取ったあとで、承認済みの人数を数える（ロックより前に数えると、待っているあいだに古くなる）
            $approvedCount = $course->students()->count();

            // ⑤ 定員と比べる
            if ($approvedCount >= $course->capacity) {
                return '「'.$course->name.'」は定員（'.$course->capacity.'人）に達しているため承認できません';
            }

            // ⑥ 保存する。status は $fillable に入れていないので1つずつ代入する
            $locked->status = TimetableEntry::STATUS_APPROVED;
            $locked->decided_at = now();
            $locked->save();

            return null;
        });  // ここでコミットされ、ロックが外れる（待っていた別のリクエストが動き出す）

        if ($error) {
            return redirect('/admin/entries')->with('error', $error);
        }

        return redirect('/admin/entries')->with('status', '承認しました');
    }

    public function reject(TimetableEntry $entry)
    {
        $error = DB::transaction(function () use ($entry) {
            // 申請の行をロックして最新の状態を読み直す（同時に承認・取り消しされていないかを確かめるため）
            $locked = TimetableEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();

            // 許される状態の移り方は「申請中 → 却下」だけ
            if (! $locked->isPending()) {
                return 'この申請はすでに「'.$locked->statusLabel().'」になっているため却下できません';
            }

            $locked->status = TimetableEntry::STATUS_REJECTED;
            $locked->decided_at = now();
            $locked->save();

            return null;
        });

        if ($error) {
            return redirect('/admin/entries')->with('error', $error);
        }

        return redirect('/admin/entries')->with('status', '却下しました');
    }
}
