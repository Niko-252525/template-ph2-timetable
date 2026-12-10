<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableEntry extends Model
{
    // 保存できるのは「誰が」「どの授業を取ったか」
    protected $fillable = ['user_id', 'course_id'];

    // この行が指している授業（1つ）
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    // この行を登録したユーザー（1人）
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}