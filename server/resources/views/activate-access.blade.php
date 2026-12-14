<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Активировать доступ · SUNOBOOM</title>
<style>@include('access-style')</style>
</head>
<body class="access-entry">
<main>
  @include('access-brand')
  <h1>Активировать доступ</h1>
  <p>Заявка одобрена. Введи пароль, который ты указал в заявке.</p>
  @if ($message ?? null)
    <p role="alert">{{ $message }}</p>
  @endif
  <form method="post" action="{{ request()->getRequestUri() }}">
    @csrf
    <label for="password">Пароль</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>
    <button type="submit">Активировать аккаунт</button>
  </form>
  <a class="secondary" href="{{ route('login', absolute: false) }}">Ко входу</a>
</main>
</body>
</html>
