<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    // レビューを消してよいのは、そのレビューを投稿した本人だけ
    public function delete(User $user, Review $review): bool
    {
        return $user->id === (int) $review->user_id;
    }
}
