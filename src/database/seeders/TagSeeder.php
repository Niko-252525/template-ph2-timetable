<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    /**
     * タグと「どの授業に付けるか」（授業は科目コードで指定）
     * 何回実行しても同じ状態になるように書く（冪等性）
     */
    public function run(): void
    {
        $tags = [
            '演習あり' => ['CS101', 'PG220', 'DS230', 'PG120', 'UX250', 'BZ120'],
            '少人数' => ['EN101', 'EN102', 'CN100', 'UX250', 'SE300'],
            '英語で実施' => ['EN101', 'EN102'],
            'レポート評価' => ['IE110', 'SO120', 'HI130', 'LI140', 'CA200', 'ART100'],
            '1年生向け' => ['CS101', 'EC100', 'IE110', 'EN101', 'PS100', 'LW110'],
        ];

        foreach ($tags as $name => $codes) {
            // ① タグがなければ作る。あれば既存のものを使う（2回目以降は増えない）
            $tag = Tag::firstOrCreate(['name' => $name]);

            // ② 科目コードから授業の id を引く
            $courseIds = Course::whereIn('code', $codes)->pluck('id');

            // ③ まだ紐付いていない授業だけを中間テーブルに足す
            //    attach() だと2回目で複合主キー違反（course_tag_pkey）になるので syncWithoutDetaching() を使う
            $tag->courses()->syncWithoutDetaching($courseIds);
        }
    }
}
