<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('timetable_entries', function (Blueprint $table) {
            // ① users.id を指す user_id を足す（ユーザーを消したら、その人の時間割も一緒に消える）
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // ② UNIQUE(course_id) を外して、UNIQUE(user_id, course_id) に付け替える
            //    （同じ授業でも、別のユーザーなら登録できる。同じユーザーは1回だけ）
            $table->dropUnique(['course_id']);
            $table->unique(['user_id', 'course_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('timetable_entries', function (Blueprint $table) {
            // ① UNIQUE(user_id, course_id) を外して、UNIQUE(course_id) に戻す
            //    （複数のユーザーが同じ授業を登録していると、ここでエラーになる）
            $table->dropUnique(['user_id', 'course_id']);
            $table->unique('course_id');

            // ② 外部キーを外して、user_id を消す
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
