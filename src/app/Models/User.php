<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     * is_admin はここに入れない（登録フォームから管理者になれないようにする）
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    // このユーザーが申請した時間割の行（申請中・承認・却下のすべて。0件以上）
    public function entries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class);
    }

    // このユーザーが投稿したレビュー（0件以上）
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    // このユーザーが受講している授業（承認済みだけ。0件以上）
    // 中間テーブルは timetable_entries。第3引数が「このユーザー」側、第4引数が「授業」側のカラム
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'timetable_entries', 'user_id', 'course_id')
            ->wherePivot('status', TimetableEntry::STATUS_APPROVED)
            ->withTimestamps();
    }

    // このユーザーが「気になる」に入れている授業（0件以上）
    public function favoriteCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'favorites', 'user_id', 'course_id')
            ->withTimestamps();
    }
}
