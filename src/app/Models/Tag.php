<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    protected $fillable = ['name'];

    // このタグが付いている授業（0件以上）
    // 中間テーブルは命名規則どおりの course_tag なので、テーブル名・キー名は省略できる
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class);
    }
}
