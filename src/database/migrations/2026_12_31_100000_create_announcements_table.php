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
        // 【W11】授業のお知らせ（休講・教室変更など）。1つの授業に0件以上
        // 既存のテーブルは変えず、新しいテーブルを1つ足すだけ
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            // どの授業のお知らせか（授業は正本のデータで消さないので、cascade は付けない）
            $table->foreignId('course_id')->constrained();
            // だれが出したか（教務課のユーザー）。そのユーザーが消えてもお知らせは残すので、空を許して null にする
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // タイトル（100文字以内はバリデーションでも止める）
            $table->string('title', 100);
            // 本文（2000文字以内はバリデーションで止める）
            $table->text('body');
            $table->timestamps();

            // 「この授業のお知らせを新しい順に」「最近7日間のお知らせ」をよく取るので索引を付ける
            $table->index(['course_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
