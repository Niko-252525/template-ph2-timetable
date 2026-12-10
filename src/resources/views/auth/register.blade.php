<h1>ユーザー登録</h1>

<form method="POST" action="/register">
    @csrf

    <p>
        <label>名前
            <input type="text" name="name" value="{{ old('name') }}">
        </label>
        @error('name')
            <span style="color: red;">{{ $message }}</span>
        @enderror
    </p>

    <p>
        <label>メールアドレス
            <input type="text" name="email" value="{{ old('email') }}">
        </label>
        @error('email')
            <span style="color: red;">{{ $message }}</span>
        @enderror
    </p>

    <p>
        <label>パスワード（8文字以上）
            <input type="password" name="password">
        </label>
        @error('password')
            <span style="color: red;">{{ $message }}</span>
        @enderror
    </p>

    <p>
        <label>パスワード（確認用）
            <input type="password" name="password_confirmation">
        </label>
    </p>

    <button type="submit">登録する</button>
</form>

<p>アカウントをお持ちの方は <a href="/login">ログイン</a></p>
