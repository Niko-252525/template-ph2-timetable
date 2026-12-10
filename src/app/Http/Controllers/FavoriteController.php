<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    // 「気になる」に追加する（POST /courses/{course}/favorite）
    // 「切り替え（toggle）」ではなく「追加」と「解除」を別のリクエストにしている
    // → 2つのタブで同じ授業の☆を押しても、2回目は「すでに追加済み」なので何も起きない
    //   （toggle だと2回目で解除されてしまい、押した人の意図と逆になる）
    public function store(Request $request, Course $course)
    {
        try {
            // まだ入っていないときだけ中間テーブルに足す（すでにあれば何もしない）
            $request->user()->favoriteCourses()->syncWithoutDetaching([$course->id]);
        } catch (UniqueConstraintViolationException $e) {
            // 「確認」と「INSERT」の間に別のタブから同じ組み合わせが入った場合
            // DB の複合主キー（favorites_pkey）が二重登録を止めてくれるので、エラー画面にせずそのまま戻る
        }

        return back();
    }

    // 「気になる」から外す（DELETE /courses/{course}/favorite）
    // すでに外れていても detach() はエラーにならない（0件消すだけ）
    public function destroy(Request $request, Course $course)
    {
        $request->user()->favoriteCourses()->detach($course->id);

        return back();
    }
}
