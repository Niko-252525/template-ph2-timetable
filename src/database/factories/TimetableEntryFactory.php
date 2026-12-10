<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * 【W12】テスト用の時間割の行（申請）を作る
 * status と decided_at は $fillable に入れていないが、factory は $fillable を無視して値を入れられる
 * → テストのために $fillable に status を足さずに、承認済み・却下の行を用意できる
 *
 * @extends Factory<TimetableEntry>
 */
class TimetableEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'course_id' => Course::factory(),
            'status' => TimetableEntry::STATUS_PENDING,
            'decided_at' => null,
        ];
    }

    // 申請中
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TimetableEntry::STATUS_PENDING,
            'decided_at' => null,
        ]);
    }

    // 承認済み
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TimetableEntry::STATUS_APPROVED,
            'decided_at' => now(),
        ]);
    }

    // 却下
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TimetableEntry::STATUS_REJECTED,
            'decided_at' => now(),
        ]);
    }
}
