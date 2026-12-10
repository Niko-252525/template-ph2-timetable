<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableEntry extends Model
{
    // 保存できるのは「どの授業を取ったか」だけ
    protected $fillable = ['course_id'];

    // この行が指している授業（1つ）
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}