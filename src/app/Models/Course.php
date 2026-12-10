<?php

namespace App\Models;

use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    // 【W12】テストで授業を作るための factory（CourseFactory）を使えるようにする
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    // courses には created_at / updated_at がないので、日時を書き込まない
    public $timestamps = false;

    // この授業を指している時間割の行（申請中・承認・却下のすべて。0件以上）
    public function entries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class);
    }

    // この授業に投稿されたレビュー（0件以上）
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    // 【W11】この授業のお知らせ（0件以上）
    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    // この授業に付いているタグ（0件以上）
    // 中間テーブルは命名規則どおりの course_tag なので省略できる
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    // この授業の受講者（承認済みの学生だけ。0人以上）
    // 中間テーブルは timetable_entries。命名規則（course_user）と違うので、テーブル名を指定する
    // 第3引数：中間テーブルの中で「この授業（Course）」を指すカラム
    // 第4引数：中間テーブルの中で「相手（User）」を指すカラム
    // W10：申請中・却下の学生は受講者ではないので、中間テーブルの status で絞る
    //      → WHERE timetable_entries.status = 'approved' が付く（withCount('students') にも効く）
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'timetable_entries', 'course_id', 'user_id')
            ->wherePivot('status', TimetableEntry::STATUS_APPROVED)
            ->withTimestamps();
    }

    // この授業を「気になる」に入れているユーザー（0人以上）
    // 中間テーブルは favorites（命名規則と違うのでテーブル名を指定する）
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites', 'course_id', 'user_id')
            ->withTimestamps();
    }
}
