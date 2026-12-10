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
        // 「気になる授業」：users と courses をつなぐ2本目の中間テーブル
        // timetable_entries（履修登録）とは目的が違うので、別のテーブルにする
        // 命名規則どおりなら course_user だが、意味が分かるように favorites にする
        // （モデル側の belongsToMany でテーブル名を指定する）
        Schema::create('favorites', function (Blueprint $table) {
            // ユーザーや授業を消したら、その「気になる」も一緒に消える
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // 複合主キー：同じユーザーが同じ授業を2回「気になる」に入れようとすると DB が拒否する
            $table->primary(['user_id', 'course_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
