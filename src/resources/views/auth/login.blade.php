<h1>ログイン</h1>

<form method="POST" action="/login">
    @csrf

    <p>
        <label>メールアドレス
            <input type="text" name="email" value="{{ old('email') }}">
        </label>
        @error('email')
            <span style="color: red;">{{ $message }}</span>
        @enderror
    </p>

    <p>
        <label>パスワード
            <input type="password" name="password">
        </label>
        @error('password')
            <span style="color: red;">{{ $message }}</span>
        @enderror
    </p>

    <button type="submit">ログイン</button>
</form>

<p>はじめての方は <a href="/register">ユーザー登録</a></p>
