<?php

namespace App\Mail;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// 【W11】授業のお知らせを、履修している学生1人に知らせるメール
// 件名と本文をこのクラスにまとめておき、送る側（コントローラー）は「だれに送るか」だけを書く
class CourseAnnouncementMail extends Mailable
{
    // public なプロパティは、そのままメール本文のビューで使える
    public function __construct(
        public Course $course,
        public Announcement $announcement,
        public User $student,
    ) {
    }

    // 件名：【授業名】お知らせのタイトル
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '【'.$this->course->name.'】'.$this->announcement->title,
        );
    }

    // 本文：resources/views/mail/course-announcement.blade.php（テキストメール）
    public function content(): Content
    {
        return new Content(
            text: 'mail.course-announcement',
        );
    }
}
