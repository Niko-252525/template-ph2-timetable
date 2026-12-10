<?php

namespace App\Policies;

use App\Models\TimetableEntry;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TimetableEntryPolicy
{
    // 時間割の行（申請）を取り消してよいのは、その行を申請した本人で、かつ「申請中」のときだけ
    // 承認・却下が決まった行は、本人でも消せない（受講者の数や却下の記録が変わってしまうため）
    // user_id は DB から取った値、$user->id はセッションのユーザー。どちらもフォームの値は使わない
    public function delete(User $user, TimetableEntry $entry): Response
    {
        if ($user->id !== (int) $entry->user_id) {
            return Response::deny('他の人の申請は取り消せません');
        }

        if (! $entry->isPending()) {
            return Response::deny('承認・却下が決まった申請は取り消せません');
        }

        return Response::allow();
    }
}
