<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Запросить доступ · SUNOBOOM</title>
<style>@include('access-style')</style>
</head>
<body class="access-entry">
<main>
  @include('access-brand')
  <h1>Запросить доступ</h1>
  @if (session('access_request_sent'))
    <p class="success" role="status">Заявка отправлена. Если администратор её одобрит, на почту придёт письмо с активацией.</p>
  @else
    <p>Аккаунт активируется после одобрения заявки и подтверждения по почте.</p>
    @if ($errors->any())
      <p role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="post" action="{{ route('access-request.submit', absolute: false) }}">
      @csrf
      <label for="email">Электронная почта</label>
      <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" autocapitalize="none" spellcheck="false" maxlength="254" required>
      <label for="password">Пароль</label>
      <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" pattern="(?=.*\p{Ll})(?=.*\p{Lu})(?=.*[\p{P}\p{S}]).*" title="Добавь строчную букву, заглавную букву и спецсимвол" aria-describedby="password-hint" required>
      <p id="password-hint" class="optional">От 8 символов: минимум одна строчная буква, одна заглавная и один спецсимвол (например, ! или ?). Этот пароль понадобится для активации и входа.</p>
      <label for="message">Сообщение <span class="optional">(необязательно)</span></label>
      <textarea id="message" name="message" maxlength="500" rows="3">{{ old('message') }}</textarea>
      <button type="submit">Отправить заявку</button>
    </form>
  @endif
  <a class="secondary" href="{{ route('login', absolute: false) }}">Вернуться ко входу</a>
</main>
</body>
</html>
