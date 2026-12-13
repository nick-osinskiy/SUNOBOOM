<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Запросить доступ · SUNOBOOM</title>
<style>@include('access-style')</style>
</head>
<body>
<main>
  <div class="brand"><span class="mark" aria-hidden="true">♪</span> SUNOBOOM</div>
  <h1>Запросить доступ</h1>
  @if (session('access_request_sent'))
    <p class="success" role="status">Заявка отправлена. Если администратор одобрит доступ, он свяжется с тобой по указанной почте.</p>
  @else
    <p>Администратор увидит заявку. Отправка не создаёт аккаунт.</p>
    @if ($errors->any())
      <p role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="post" action="{{ route('access-request.submit', absolute: false) }}">
      @csrf
      <label for="email">Электронная почта</label>
      <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" autocapitalize="none" spellcheck="false" maxlength="254" required>
      <label for="name">Имя <span class="optional">(необязательно)</span></label>
      <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="100">
      <label for="message">Сообщение <span class="optional">(необязательно)</span></label>
      <textarea id="message" name="message" maxlength="500" rows="3">{{ old('message') }}</textarea>
      <button type="submit">Отправить заявку</button>
    </form>
  @endif
  <a class="secondary" href="{{ route('login', absolute: false) }}">Вернуться ко входу</a>
</main>
</body>
</html>
