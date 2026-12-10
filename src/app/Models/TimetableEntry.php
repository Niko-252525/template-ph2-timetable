<?php

namespace App\Models;

use Database\Factories\TimetableEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableEntry extends Model
{
    // 【W12】テストで「申請中・承認・却下」の行を作るための factory（TimetableEntryFactory）を使えるようにする
    /** @use HasFactory<TimetableEntryFactory> */
    use HasFactory;

    // 状態（status 列に入る値）
    public const STATUS_PENDING = 'pending';    // 申請中
    public const STATUS_APPROVED = 'approved';  // 承認
    public const STATUS_REJECTED = 'rejected';  // 却下

    // 保存できるのは「誰が」「どの授業を取ったか」
    // status と decided_at は $fillable に入れない（フォームから「承認」を送られても変えられないようにする）
    protected $fillable = ['user_id', 'course_id'];

    // new したばかりの行は「申請中」（DB の既定値と同じ）
    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    // 画面に出す日本語の状態名
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => '申請中',
            self::STATUS_APPROVED => '承認',
            self::STATUS_REJECTED => '却下',
        };
    }

    // この行が指している授業（1つ）
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    // この行を申請したユーザー（1人）
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
