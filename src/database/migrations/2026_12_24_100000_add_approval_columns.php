<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // ① 時間割の行に「状態」と「承認か却下が決まった日時」を足す
        //    状態は1つの列で持つ（pending：申請中 / approved：承認 / rejected：却下）
        //    既存の行にも既定値の pending が入るので、あとの④で承認済みに直す
        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->string('status', 20)->default('pending');
            $table->timestamp('decided_at')->nullable();
        });

        // ② 3つ以外の値が入らないように、DB でも CHECK 制約で守る
        //    （Laravel のスキーマビルダーには CHECK 制約を作るメソッドがないので、ここだけ SQL で書く）
        DB::statement("ALTER TABLE timetable_entries ADD CONSTRAINT timetable_entries_status_check CHECK (status IN ('pending', 'approved', 'rejected'))");

        // ③ 授業ごとの定員（既定値は40人）と、管理者かどうか（既定値は false）
        Schema::table('courses', function (Blueprint $table) {
            $table->integer('capacity')->default(40);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });

        // ④ W9 までに登録した行は、承認の仕組みがなかったころに決まったものなので承認済みにする
        //    決まった日時は、登録した日時（created_at）とみなす
        DB::table('timetable_entries')->update([
            'status' => 'approved',
            'decided_at' => DB::raw('created_at'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('capacity');
        });

        DB::statement('ALTER TABLE timetable_entries DROP CONSTRAINT timetable_entries_status_check');

        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->dropColumn(['status', 'decided_at']);
        });
    }
};
