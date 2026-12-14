<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Вход в SUNOBOOM</title>
<style>
@include('access-style')
body.login-page {
  background: #0b1424 url('/assets/login-midnight-fabric.webp') repeat center top / 960px 960px;
}
body.login-page main {
  border-color: #42435b;
  box-shadow: 0 22px 85px #03060ec9;
}
body.login-page form input { min-height: 40px; padding-block: 8px; }
body.login-page form button[type="submit"] { margin-top: 40px; }
@media (pointer: coarse) {
  body.login-page form input { min-height: 44px; }
}
body.login-page form label[for="password"] { margin-top: 7px; }
@media (forced-colors: active) {
  body.login-page { background: Canvas; }
}
</style>
</head>
<body class="login-page">
<main>
  @include('access-brand')
  <h1>Вход в лабораторию</h1>
  @if (session('access_activated')) <p class="success" role="status">Аккаунт активирован. Войди с почтой и паролем.</p> @endif
  <p>Для участников SUNOBOOM. Доступ выдаёт администратор.</p>
  @if (isset($message) || $errors->any())
    <p id="login-error" role="alert">{{ $message ?? $errors->first() }}</p>
  @endif
  <form method="post" action="{{ route('login.submit', absolute: false) }}">
    @csrf
    <label for="email">Электронная почта</label>
    <input id="email" name="email" type="email" value="{{ $email ?? old('email') }}" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="254" required>
    <label for="password">Пароль</label>
    <input id="password" name="password" type="password" autocomplete="current-password" maxlength="72" required>
    <button type="submit">Войти</button>
  </form>
  <a class="secondary" href="{{ route('access-request', absolute: false) }}">Запросить доступ</a>
</main>
</body>
</html>
