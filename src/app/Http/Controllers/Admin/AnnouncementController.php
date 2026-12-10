<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\CourseAnnouncementMail;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

// 【W11】教務課（管理者）が授業のお知らせを出す
// 管理者かどうかはルート（middleware('can:admin')）で確かめているので、ここに来るのは管理者だけ
// 学生がリクエストを送っても、ここに来る前に 403 で止まる（保存もメールの送信もされない）
class AnnouncementController extends Controller
{
    public function store(Request $request, Course $course)
    {
        // フォームの項目名は announcement[title] / announcement[body]
        // 同じ画面のレビューのフォームも body を使うので、名前をぶつけない（エラーや old() が混ざらないように）
        $validated = $request->validate([
            'announcement.title' => ['required', 'string', 'max:100'],
            'announcement.body' => ['required', 'string', 'max:2000'],
        ], [
            'announcement.title.required' => 'タイトルを入力してください',
            'announcement.title.string' => 'タイトルを入力してください',
            'announcement.title.max' => 'タイトルは100文字以内で入力してください',
            'announcement.body.required' => '本文を入力してください',
            'announcement.body.string' => '本文を入力してください',
            'announcement.body.max' => '本文は2000文字以内で入力してください',
        ])['announcement'];

        // ① お知らせを保存する
        //    対象の授業は URL の {course}、出した人はセッションのユーザーから決める（フォームの値は使わない）
        $announcement = $course->announcements()->make($validated);
        $announcement->user_id = $request->user()->id;
        $announcement->save();

        // ② 送り先：この授業を「履修している学生」＝ 申請が承認された学生だけ
        //    students() は timetable_entries.status = 'approved' で絞ってある（W10）
        //    → 申請中・却下の学生、ほかの授業の学生には送らない
        $students = $course->students()->orderBy('users.id')->get(['users.id', 'users.name', 'users.email']);

        // ③ 1人に1通ずつ送る（宛先に他の学生のアドレスが見えないように、まとめて To や Cc に入れない）
        foreach ($students as $student) {
            logger('[お知らせメール] '.$course->name.' → '.$student->name.' <'.$student->email.'>');
            Mail::to($student)->send(new CourseAnnouncementMail($course, $announcement, $student));
        }

        return redirect("/courses/{$course->id}")
            ->with('status', 'お知らせを出し、履修している学生 '.$students->count().'人にメールを送りました');
    }
}
