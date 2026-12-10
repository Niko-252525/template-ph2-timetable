<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    // フォームから受け取って保存してよいのは「どの授業か」と「本文」だけ
    // user_id は $fillable に入れない（投稿者はセッションのユーザーから決める）
    protected $fillable = ['course_id', 'body'];

    // このレビューを書いたユーザー（1人）
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // このレビューの対象の授業（1つ）
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
