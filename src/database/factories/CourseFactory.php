<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * 【W12】テスト用の授業を作る
 * テストのたびに新しい授業を作るので、承認済みの人数は 0 人から始まる
 * （開発中の申請が残っている既存の授業を使うと、人数が決まらないため）
 *
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'TEST'.fake()->unique()->numerify('###'),
            'name' => 'テスト用の授業 '.fake()->unique()->numerify('###'),
            'teacher' => fake()->name(),
            'day' => fake()->numberBetween(1, 5),      // 1=月 〜 5=金
            'period' => fake()->numberBetween(1, 6),   // 1限 〜 6限
            'room' => 'T101',
            'credits' => 2,
            'required' => false,
            'capacity' => 40,
        ];
    }

    // 定員を決める（例：Course::factory()->capacity(2)->create()）
    public function capacity(int $capacity): static
    {
        return $this->state(fn (array $attributes) => [
            'capacity' => $capacity,
        ]);
    }
}
