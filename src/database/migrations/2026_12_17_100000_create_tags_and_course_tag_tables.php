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
        // タグ（「演習あり」「少人数」など）。同じ名前のタグは1つだけ
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // 授業とタグの中間テーブル（多対多）
        // 名前は Laravel の命名規則どおり「2つのモデル名の単数形をアルファベット順に _ でつなぐ」→ course_tag
        Schema::create('course_tag', function (Blueprint $table) {
            // course_id は courses.id を、tag_id は tags.id を指す
            // 授業やタグを消したら、その紐付けの行も一緒に消える（カスケード削除）
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();

            // 複合主キー：同じ授業に同じタグを2回付けようとすると DB が拒否する
            $table->primary(['course_id', 'tag_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 中間テーブルが tags を参照しているので、先に中間テーブルを消す
        Schema::dropIfExists('course_tag');
        Schema::dropIfExists('tags');
    }
};
