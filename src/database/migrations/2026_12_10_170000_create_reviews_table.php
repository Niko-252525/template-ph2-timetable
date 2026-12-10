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
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            // 投稿者（ユーザーを消したら、その人のレビューも一緒に消える）
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // 対象の授業
            $table->foreignId('course_id')->constrained();
            // レビュー本文（1000文字以内はバリデーションで止める）
            $table->text('body');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
