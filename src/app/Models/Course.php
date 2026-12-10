<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    // courses には created_at / updated_at がないので、日時を書き込まない
    public $timestamps = false;

    // この授業を指している時間割の行（0件以上）
    public function entries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class);
    }

    // この授業に投稿されたレビュー（0件以上）
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
