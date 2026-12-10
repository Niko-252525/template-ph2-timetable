<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // ユーザー登録フォームを表示する
    public function showRegister()
    {
        return view('auth.register');
    }

    // 入力を検証してユーザーを作り、そのままログインさせる
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            // 空欄も「8文字以上」のメッセージで止めるため required を付ける
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => '名前を入力してください',
            'name.max' => '名前は255文字以内で入力してください',
            'email.required' => 'メールアドレスを入力してください',
            'email.email' => 'メールアドレスの形式で入力してください',
            'email.max' => 'メールアドレスは255文字以内で入力してください',
            'email.unique' => 'このメールアドレスはすでに登録されています',
            'password.required' => 'パスワードは8文字以上で入力してください',
            'password.min' => 'パスワードは8文字以上で入力してください',
            'password.confirmed' => 'パスワードが確認用と一致しません',
        ]);

        // password は User モデルの 'hashed' キャストで Bcrypt のハッシュ値になって保存される
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        Auth::login($user);

        // セッション固定化攻撃を防ぐため、ログインしたらセッション ID を作り直す
        $request->session()->regenerate();

        return redirect('/entries');
    }

    // ログインフォームを表示する
    public function showLogin()
    {
        return view('auth.login');
    }

    // メールアドレスとパスワードで認証する
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'メールアドレスを入力してください',
            'password.required' => 'パスワードを入力してください',
        ]);

        // パスワードの照合（ハッシュ値との比較）は Auth::attempt に任せる
        if (! Auth::attempt($credentials)) {
            // どちらが違うかは教えない。メールアドレスだけ入力欄に残す
            return back()
                ->withErrors(['email' => 'メールアドレスかパスワードが違います'])
                ->onlyInput('email');
        }

        // セッション固定化攻撃を防ぐため、ログインしたらセッション ID を作り直す
        $request->session()->regenerate();

        // /login に飛ばされる前に開こうとしていた URL があればそこへ、なければ /entries へ
        return redirect()->intended('/entries');
    }

    // ログアウトする
    public function logout(Request $request)
    {
        Auth::logout();

        // セッションを捨てて、CSRF トークンも作り直す
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
