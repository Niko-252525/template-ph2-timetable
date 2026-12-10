<?php

namespace App\Policies;

use App\Models\TimetableEntry;
use App\Models\User;

class TimetableEntryPolicy
{
    // 時間割の行を消してよいのは、その行を登録した本人だけ
    // user_id は DB から取った値、$user->id はセッションのユーザー。どちらもフォームの値は使わない
    public function delete(User $user, TimetableEntry $entry): bool
    {
        return $user->id === (int) $entry->user_id;
    }
}
