<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход — Admin Polls</title>
    <style>
        * { box-sizing: border-box; } body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.25rem; background: #f4f6fb; color: #172033; font: 16px/1.5 system-ui, sans-serif; }
        .card { width: min(100%, 430px); background: #fff; border: 1px solid #e2e7f0; border-radius: 14px; padding: 1.5rem; box-shadow: 0 10px 35px #1d2d4a12; } h1 { margin: 0; font-size: 1.65rem; } p { color: #68758b; margin: .45rem 0 1.3rem; }
        label { display: block; margin: 1rem 0 .35rem; font-weight: 650; } input { width: 100%; border: 1px solid #cbd4e2; border-radius: 8px; padding: .75rem .8rem; font: inherit; }
        button { width: 100%; margin-top: 1.25rem; border: 0; border-radius: 8px; padding: .8rem; background: #2854c5; color: white; font: inherit; font-weight: 700; cursor: pointer; } .error { margin-top: .35rem; color: #a61b2b; }
    </style>
</head>
<body>
    <main class="card">
        <h1>Admin Polls</h1>
        <p>Войдите, чтобы управлять системой опросов.</p>
        @if ($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('admin.login.store') }}">
            @csrf
            <label for="username">Логин</label>
            <input id="username" name="username" type="text" autocomplete="username" value="{{ old('username') }}" required autofocus>
            @error('username')<div class="error">{{ $message }}</div>@enderror
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            @error('password')<div class="error">{{ $message }}</div>@enderror
            <button type="submit">Войти</button>
        </form>
    </main>
</body>
</html>
