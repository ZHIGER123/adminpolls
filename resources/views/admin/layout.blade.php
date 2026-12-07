<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin Polls')</title>
    <style>
        :root { color-scheme: light; font-family: Inter, ui-sans-serif, system-ui, sans-serif; color: #172033; background: #f4f6fb; }
        * { box-sizing: border-box; } body { margin: 0; } a { color: #2854c5; text-decoration: none; } a:hover { text-decoration: underline; }
        .topbar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem max(1.25rem, calc((100% - 1100px)/2)); background: #15203a; color: white; }
        .brand { color: white; font-weight: 750; letter-spacing: .02em; } .nav { display: flex; align-items: center; gap: 1rem; } .nav a { color: #dce5ff; }
        .page { max-width: 1100px; margin: 2rem auto; padding: 0 1.25rem; } h1 { margin: 0 0 1.25rem; font-size: clamp(1.5rem, 3vw, 2rem); }
        .card { background: white; border: 1px solid #e2e7f0; border-radius: 12px; padding: 1.25rem; box-shadow: 0 4px 18px #1d2d4a0a; }
        .actions { display: flex; align-items: center; flex-wrap: wrap; gap: .65rem; } .button { display: inline-flex; align-items: center; justify-content: center; border: 0; border-radius: 8px; padding: .65rem .95rem; background: #2854c5; color: white; font: inherit; font-weight: 650; cursor: pointer; }
        .button.secondary { background: #e9eef8; color: #203154; } .button.danger { background: #b42336; } .inline { display: inline; }
        table { width: 100%; border-collapse: collapse; } th, td { padding: .8rem .65rem; text-align: left; border-bottom: 1px solid #e8ecf3; vertical-align: top; } th { color: #52617b; font-size: .82rem; text-transform: uppercase; letter-spacing: .04em; }
        label { display: block; margin: .85rem 0 .35rem; font-weight: 650; } input, textarea, select { width: 100%; border: 1px solid #cbd4e2; border-radius: 8px; padding: .7rem .8rem; font: inherit; background: white; } textarea { min-height: 7rem; resize: vertical; }
        .error { color: #a61b2b; margin-top: .35rem; } .flash { padding: .85rem 1rem; margin-bottom: 1rem; border-radius: 8px; background: #e4f7eb; color: #146c3e; }
        .error-box { padding: .85rem 1rem; margin-bottom: 1rem; border-radius: 8px; background: #fff0f0; color: #9b1c1c; } .muted { color: #68758b; } .pagination { margin-top: 1rem; }
        .stack { display: grid; gap: 1rem; } .question-card { border: 1px solid #dce3ef; border-radius: 10px; padding: 1rem; background: #fbfcff; }
        .question-head { display: flex; align-items: center; justify-content: space-between; gap: .75rem; } .option-row { display: grid; grid-template-columns: 1fr auto; gap: .5rem; margin: .45rem 0; }
        .field-error { margin-top: .25rem; color: #a61b2b; font-size: .9rem; } .filters { display: grid; grid-template-columns: repeat(4, minmax(130px, 1fr)) auto; gap: .65rem; align-items: end; }
        .badge { display: inline-block; padding: .2rem .5rem; border-radius: 999px; background: #edf1f7; color: #31415f; font-size: .8rem; }
        .field-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; } .checkbox-line { display: flex; align-items: center; gap: .5rem; margin: .7rem 0; }
        .checkbox-line input { width: auto; } fieldset { border: 0; padding: 0; margin: 0; min-width: 0; } .section-title { margin: 0 0 .6rem; font-size: 1.1rem; }
        @media (max-width: 760px) { .filters, .field-row { grid-template-columns: 1fr; } }
        .login-shell { min-height: 100vh; display: grid; place-items: center; padding: 1.25rem; } .login-card { width: min(100%, 430px); } .login-card h1 { margin-bottom: .5rem; }
        @media (max-width: 700px) { .topbar { align-items: flex-start; flex-direction: column; } .nav { flex-wrap: wrap; } table { font-size: .9rem; } th, td { padding: .6rem .4rem; } }
    </style>
</head>
<body>
@if (auth()->check())
    <header class="topbar">
        <a class="brand" href="{{ route('admin.dashboard') }}">Admin Polls</a>
        <nav class="nav" aria-label="Основная навигация">
            <span>{{ auth()->user()->name }}</span>
            @can('view-polls')<a href="{{ route('admin.polls.index') }}">Опросы</a>@endcan
            @can('manage-system')<a href="{{ route('admin.categories.index') }}">Категории</a>@endcan
            <form class="inline" method="POST" action="{{ route('admin.logout') }}">@csrf<button class="button secondary" type="submit">Выйти</button></form>
        </nav>
    </header>
@endif
<main class="page">
    @if (session('success'))<div class="flash" role="status">{{ session('success') }}</div>@endif
    @if ($errors->has('category'))<div class="error-box" role="alert">{{ $errors->first('category') }}</div>@endif
    @yield('content')
</main>
</body>
</html>
