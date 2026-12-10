<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * 管理者（教務課）1人と、ゼミの定員を入れる
     * 何回実行しても同じ状態になるように書く（2回実行しても管理者は1人のまま）
     */
    public function run(): void
    {
        // ① メールアドレスで探し、なければ作る・あれば名前とパスワードを上書きする
        //    パスワードは User の casts（'password' => 'hashed'）でハッシュにして保存される
        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => '教務課', 'password' => 'password123'],
        );

        // ② is_admin は $fillable に入れていない（登録フォームに is_admin=1 を足されても管理者にならないようにするため）
        //    なので、ここでは1つずつ代入して保存する
        $admin->is_admin = true;
        $admin->save();

        // ③ ゼミ（SE300）の定員を3人にする
        Course::where('code', 'SE300')->update(['capacity' => 3]);
    }
}
