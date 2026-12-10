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
            // ① UNIQUE(day, period) を外す
            $table->dropUnique(['day', 'period']);

            // ② 古い4列を消す
            $table->dropColumn(['day', 'period', 'title', 'room']);

            // ③ courses.id を指す course_id を足す（同じ授業は1回だけ）
            $table->foreignId('course_id')->unique()->constrained();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('timetable_entries', function (Blueprint $table) {
            // ① 外部キーを外して、course_id を消す
            $table->dropForeign(['course_id']);
            $table->dropColumn('course_id');

            // ② W4 の4列と UNIQUE(day, period) を戻す
            $table->smallInteger('day');
            $table->smallInteger('period');
            $table->string('title');
            $table->string('room')->nullable();
            $table->unique(['day', 'period']);
        });
    }
};