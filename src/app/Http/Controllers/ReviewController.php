<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    // 授業にレビューを投稿する
    public function store(Request $request, Course $course)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ], [
            'body.required' => 'レビューを入力してください',
            'body.string' => 'レビューを入力してください',
            'body.max' => 'レビューは1000文字以内で入力してください',
        ]);

        // 投稿者はフォームの値（user_id など）ではなく、セッションのユーザーから決める
        // 対象の授業も URL の {course} から決める
        $request->user()->reviews()->create([
            'course_id' => $course->id,
            'body' => $validated['body'],
        ]);

        return redirect("/courses/{$course->id}");
    }

    // レビューを削除する
    public function destroy(Review $review)
    {
        // 認可：消してよいのは投稿した本人だけ（ReviewPolicy::delete）。他人なら 403 Forbidden
        Gate::authorize('delete', $review);

        $courseId = $review->course_id;
        $review->delete();

        return redirect("/courses/{$courseId}");
    }
}
