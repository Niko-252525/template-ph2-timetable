<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// 【W11】授業のお知らせ
class Announcement extends Model
{
    // 時間割に出す「最近のお知らせ」の日数
    public const RECENT_DAYS = 7;

    // フォームから受け取って保存してよいのは「タイトル」と「本文」だけ
    // course_id は URL の {course}、user_id はセッションのユーザーから決めるので $fillable に入れない
    protected $fillable = ['title', 'body'];

    // このお知らせの対象の授業（1つ）
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    // このお知らせを出したユーザー（教務課。消えていれば null）
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
